<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_admin();

$pdo = db();
$currentHeroPath = hero_image_path();

$fields = [
    'store_name'              => ['label' => 'Tên cửa hàng', 'type' => 'text', 'required' => true],
    'store_tagline'           => ['label' => 'Khẩu hiệu thương hiệu', 'type' => 'text', 'required' => false],
    'hotline'                 => ['label' => 'Hotline đặt hàng', 'type' => 'text', 'required' => true],
    'zalo_phone'              => ['label' => 'Số Zalo (chỉ chữ số)', 'type' => 'text', 'required' => true],
    'store_address'           => ['label' => 'Địa chỉ cửa hàng', 'type' => 'text', 'required' => false],
    'email'                   => ['label' => 'Email liên hệ', 'type' => 'text', 'required' => false],
    'opening_hours'           => ['label' => 'Giờ mở cửa', 'type' => 'text', 'required' => false],
    'announcement_text'       => ['label' => 'Thanh thông báo đầu trang', 'type' => 'text', 'required' => false],
    'shipping_fee_default'    => ['label' => 'Phí giao hàng mặc định (VNĐ)', 'type' => 'number', 'required' => true],
    'free_shipping_threshold' => ['label' => 'Ngưỡng miễn phí vận chuyển (VNĐ)', 'type' => 'number', 'required' => true],
    'vietqr_bank_name'        => ['label' => 'Ngân hàng nhận VietQR', 'type' => 'text', 'required' => true],
    'vietqr_bank_bin'         => ['label' => 'Mã BIN ngân hàng (vd: 970436)', 'type' => 'text', 'required' => false],
    'vietqr_account_no'       => ['label' => 'Số tài khoản nhận chuyển khoản', 'type' => 'text', 'required' => true],
    'vietqr_account_name'     => ['label' => 'Chủ tài khoản (không dấu)', 'type' => 'text', 'required' => true],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $errors = [];
    $values = [];

    foreach ($fields as $key => $meta) {
        $raw = trim((string) ($_POST[$key] ?? ''));
        if ($meta['type'] === 'number') {
            $num = (int) $raw;
            if ($num < 0) {
                $errors[] = $meta['label'] . ' không được âm.';
            }
            $values[$key] = (string) $num;
        } else {
            if ($meta['required'] && $raw === '') {
                $errors[] = $meta['label'] . ' không được để trống.';
            }
            $values[$key] = $raw;
        }
    }

    if ($values['zalo_phone'] !== '') {
        $values['zalo_phone'] = preg_replace('/\D+/', '', $values['zalo_phone']) ?: '';
    }

    // Ảnh hero trang chủ: tải ảnh mới, hoặc tick xóa để quay về ảnh mặc định.
    // Nếu chọn cả hai thì ảnh mới được ưu tiên.
    $newHeroPath = null;
    $newHeroFile = null;
    $removeHero = isset($_POST['remove_hero_image']);
    if (empty($errors) && !empty($_FILES['hero_image']['name'])) {
        $file = $_FILES['hero_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Tải ảnh hero lên thất bại.';
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Ảnh hero tối đa 3MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']) ?: '';
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
                $errors[] = 'Ảnh hero chỉ chấp nhận file JPG, PNG hoặc WebP.';
            } else {
                $uploadDir = __DIR__ . '/../uploads/hero';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $filename = 'hero-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                $dest = $uploadDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $newHeroPath = '/uploads/hero/' . $filename;
                    $newHeroFile = $dest;
                } else {
                    $errors[] = 'Không thể lưu file ảnh hero tải lên.';
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO store_settings (setting_key, setting_value)
                 VALUES (:k, :v)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            foreach ($values as $k => $v) {
                $stmt->execute(['k' => $k, 'v' => $v]);
            }
            if ($newHeroPath !== null) {
                $stmt->execute(['k' => 'hero_image', 'v' => $newHeroPath]);
            } elseif ($removeHero) {
                $stmt->execute(['k' => 'hero_image', 'v' => '']);
            }
            $pdo->commit();

            // Lưu DB thành công mới xóa file hero cũ.
            if (($newHeroPath !== null || $removeHero) && $currentHeroPath !== '' && $currentHeroPath !== $newHeroPath) {
                $oldHeroFile = __DIR__ . '/..' . $currentHeroPath;
                if (is_file($oldHeroFile)) {
                    unlink($oldHeroFile);
                }
            }
            set_flash('success', 'Đã lưu cài đặt cửa hàng thành công.');
            header('Location: ' . app_url('admin/settings.php'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Lưu DB thất bại thì xóa ảnh mới, giữ nguyên ảnh hero cũ.
            if ($newHeroFile !== null && is_file($newHeroFile)) {
                unlink($newHeroFile);
            }
            set_flash('error', 'Không thể lưu cài đặt. Vui lòng thử lại.');
        }
    } else {
        if ($newHeroFile !== null && is_file($newHeroFile)) {
            unlink($newHeroFile);
        }
        set_flash('error', implode(' ', $errors));
    }
}

$settings = db_store_settings();
$adminTitle = 'Cài đặt cửa hàng';
$adminActive = 'settings';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <h1 class="admin-page-title">Cài đặt cửa hàng</h1>
    <p class="section-subtitle">Cập nhật thông tin liên hệ, ảnh hero trang chủ, phí giao hàng và tài khoản nhận chuyển khoản VietQR.</p>
  </div>
</div>

<form method="post" enctype="multipart/form-data" class="panel" style="display:flex;flex-direction:column;gap:20px;">
  <?= csrf_field() ?>

  <div>
    <h2 class="panel-title">Thông tin chung &amp; Liên hệ</h2>
    <div class="form-grid form-grid-2">
      <div class="form-group">
        <label class="form-label" for="store_name"><?= e($fields['store_name']['label']) ?> <span class="req">*</span></label>
        <input id="store_name" name="store_name" type="text" class="form-control" value="<?= e($settings['store_name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="store_tagline"><?= e($fields['store_tagline']['label']) ?></label>
        <input id="store_tagline" name="store_tagline" type="text" class="form-control" value="<?= e($settings['store_tagline'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="hotline"><?= e($fields['hotline']['label']) ?> <span class="req">*</span></label>
        <input id="hotline" name="hotline" type="text" class="form-control" value="<?= e($settings['hotline'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="zalo_phone"><?= e($fields['zalo_phone']['label']) ?> <span class="req">*</span></label>
        <input id="zalo_phone" name="zalo_phone" type="text" class="form-control" value="<?= e($settings['zalo_phone'] ?? '') ?>" required>
      </div>
    </div>
    <div class="form-group" style="margin-top:14px;">
      <label class="form-label" for="store_address"><?= e($fields['store_address']['label']) ?></label>
      <input id="store_address" name="store_address" type="text" class="form-control" value="<?= e($settings['store_address'] ?? '') ?>">
    </div>
    <div class="form-grid form-grid-2" style="margin-top:14px;">
      <div class="form-group">
        <label class="form-label" for="email"><?= e($fields['email']['label']) ?></label>
        <input id="email" name="email" type="email" class="form-control" value="<?= e($settings['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="opening_hours"><?= e($fields['opening_hours']['label']) ?></label>
        <input id="opening_hours" name="opening_hours" type="text" class="form-control" value="<?= e($settings['opening_hours'] ?? '') ?>" placeholder="07:00 – 20:00 (Thứ 2 – Chủ nhật)">
      </div>
    </div>
    <div class="form-group" style="margin-top:14px;">
      <label class="form-label" for="announcement_text"><?= e($fields['announcement_text']['label']) ?></label>
      <input id="announcement_text" name="announcement_text" type="text" class="form-control" value="<?= e($settings['announcement_text'] ?? '') ?>" placeholder="Để trống sẽ tự hiện thông báo freeship mặc định">
    </div>
  </div>

  <div>
    <h2 class="panel-title">Ảnh hero trang chủ</h2>
    <img src="<?= e(hero_image_url()) ?>" alt="Ảnh hero trang chủ hiện tại" style="width:100%;height:auto;aspect-ratio:1200/520;object-fit:contain;background:#fdf9f3;border:1px solid var(--border);border-radius:var(--radius-lg);">
    <p class="section-subtitle" style="margin-top:8px;">
      <?= hero_image_path() !== '' ? 'Đang dùng ảnh đã tải lên trong admin.' : 'Đang dùng ảnh mặc định đi kèm source.' ?>
      Chọn ảnh mới để thay thế, hoặc để trống để giữ nguyên.
      Nếu bạn đã thêm ảnh slide tại <a href="<?= e(app_url('admin/hero-slides.php')) ?>">Admin &gt; Banner</a>
      thì trang chủ ưu tiên hiển thị slider; ảnh đơn ở đây chỉ dùng khi không có slide nào đang hiển thị.
    </p>
    <div class="form-group" style="margin-top:14px;">
      <label class="form-label" for="hero_image">Tải ảnh hero mới (JPG, PNG hoặc WebP, tối đa 3MB)</label>
      <input id="hero_image" name="hero_image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp">
      <p class="section-subtitle" style="margin-top:6px;">Khuyến nghị kích thước 1920 × 832 px (tỷ lệ 1200 × 520) để ảnh hiển thị đầy khung, không bị khoảng trống hai bên.</p>
    </div>
    <?php if (hero_image_path() !== ''): ?>
      <label style="display:flex;align-items:center;gap:8px;margin-top:12px;">
        <input type="checkbox" name="remove_hero_image" value="1">
        Xóa ảnh đã tải lên, quay về ảnh hero mặc định
      </label>
    <?php endif; ?>
  </div>

  <div>
    <h2 class="panel-title">Vận chuyển</h2>
    <div class="form-grid form-grid-2">
      <div class="form-group">
        <label class="form-label" for="shipping_fee_default"><?= e($fields['shipping_fee_default']['label']) ?> <span class="req">*</span></label>
        <input id="shipping_fee_default" name="shipping_fee_default" type="number" min="0" class="form-control" value="<?= e((int) ($settings['shipping_fee_default'] ?? 30000)) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="free_shipping_threshold"><?= e($fields['free_shipping_threshold']['label']) ?> <span class="req">*</span></label>
        <input id="free_shipping_threshold" name="free_shipping_threshold" type="number" min="0" class="form-control" value="<?= e((int) ($settings['free_shipping_threshold'] ?? 500000)) ?>" required>
      </div>
    </div>
  </div>

  <div>
    <h2 class="panel-title">Tài khoản nhận chuyển khoản VietQR</h2>
    <div class="form-grid form-grid-2">
      <div class="form-group">
        <label class="form-label" for="vietqr_bank_name"><?= e($fields['vietqr_bank_name']['label']) ?> <span class="req">*</span></label>
        <input id="vietqr_bank_name" name="vietqr_bank_name" type="text" class="form-control" value="<?= e($settings['vietqr_bank_name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="vietqr_bank_bin"><?= e($fields['vietqr_bank_bin']['label']) ?></label>
        <input id="vietqr_bank_bin" name="vietqr_bank_bin" type="text" class="form-control" value="<?= e($settings['vietqr_bank_bin'] ?? '') ?>" placeholder="970436">
      </div>
      <div class="form-group">
        <label class="form-label" for="vietqr_account_no"><?= e($fields['vietqr_account_no']['label']) ?> <span class="req">*</span></label>
        <input id="vietqr_account_no" name="vietqr_account_no" type="text" class="form-control" value="<?= e($settings['vietqr_account_no'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="vietqr_account_name"><?= e($fields['vietqr_account_name']['label']) ?> <span class="req">*</span></label>
        <input id="vietqr_account_name" name="vietqr_account_name" type="text" class="form-control" value="<?= e($settings['vietqr_account_name'] ?? '') ?>" required>
      </div>
    </div>
  </div>

  <div>
    <button type="submit" class="btn btn-primary">Lưu cài đặt</button>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
