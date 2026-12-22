<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_once __DIR__ . '/../includes/rich_content.php';
require_admin();

$pdo = db();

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
    'vietqr_bank_name'        => ['label' => 'Ngân hàng nhận VietQR', 'type' => 'text', 'required' => false],
    'vietqr_bank_bin'         => ['label' => 'Mã BIN ngân hàng (vd: 970436)', 'type' => 'text', 'required' => false],
    'vietqr_account_no'       => ['label' => 'Số tài khoản nhận chuyển khoản', 'type' => 'text', 'required' => false],
    'vietqr_account_name'     => ['label' => 'Chủ tài khoản (không dấu)', 'type' => 'text', 'required' => false],
    'about_content'           => ['label' => 'Nội dung trang Giới thiệu', 'type' => 'textarea', 'required' => false],
    'policy_content'          => ['label' => 'Nội dung trang Chính sách giao hàng & đổi trả', 'type' => 'textarea', 'required' => false],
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

    // Nội dung trang tĩnh: lọc XSS phía server trước khi lưu DB.
    foreach (['about_content', 'policy_content'] as $richKey) {
        $values[$richKey] = sanitize_rich_html($values[$richKey]);
    }

    if ($values['zalo_phone'] !== '') {
        $values['zalo_phone'] = preg_replace('/\D+/', '', $values['zalo_phone']) ?: '';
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
            $pdo->commit();

            set_flash('success', 'Đã lưu cài đặt cửa hàng thành công.');
            header('Location: ' . app_url('admin/settings.php'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Không thể lưu cài đặt. Vui lòng thử lại.');
        }
    } else {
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
    <p class="section-subtitle">Cập nhật thông tin liên hệ, phí giao hàng, tài khoản VietQR và nội dung trang Giới thiệu / Chính sách.</p>
  </div>
</div>

<form method="post" class="panel" style="display:flex;flex-direction:column;gap:20px;">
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
    <h2 class="panel-title">Vận chuyển</h2>
    <div class="form-grid form-grid-2">
      <div class="form-group">
        <label class="form-label" for="shipping_fee_default"><?= e($fields['shipping_fee_default']['label']) ?> <span class="req">*</span></label>
        <input id="shipping_fee_default" name="shipping_fee_default" type="number" min="0" class="form-control" value="<?= e((int) ($settings['shipping_fee_default'] ?? 0)) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="free_shipping_threshold"><?= e($fields['free_shipping_threshold']['label']) ?> <span class="req">*</span></label>
        <input id="free_shipping_threshold" name="free_shipping_threshold" type="number" min="0" class="form-control" value="<?= e((int) ($settings['free_shipping_threshold'] ?? 0)) ?>" required>
      </div>
    </div>
  </div>

  <div>
    <h2 class="panel-title">Tài khoản nhận chuyển khoản VietQR</h2>
    <p class="form-hint" style="margin-bottom:14px;">Chỉ nhập tài khoản thật của cửa hàng. Để trống BIN/số tài khoản thì trang đặt hàng thành công sẽ báo chưa cấu hình chuyển khoản và không hiển thị mã QR.</p>
    <div class="form-grid form-grid-2">
      <div class="form-group">
        <label class="form-label" for="vietqr_bank_name"><?= e($fields['vietqr_bank_name']['label']) ?></label>
        <input id="vietqr_bank_name" name="vietqr_bank_name" type="text" class="form-control" value="<?= e($settings['vietqr_bank_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="vietqr_bank_bin"><?= e($fields['vietqr_bank_bin']['label']) ?></label>
        <input id="vietqr_bank_bin" name="vietqr_bank_bin" type="text" class="form-control" value="<?= e($settings['vietqr_bank_bin'] ?? '') ?>" placeholder="970436">
      </div>
      <div class="form-group">
        <label class="form-label" for="vietqr_account_no"><?= e($fields['vietqr_account_no']['label']) ?></label>
        <input id="vietqr_account_no" name="vietqr_account_no" type="text" class="form-control" value="<?= e($settings['vietqr_account_no'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="vietqr_account_name"><?= e($fields['vietqr_account_name']['label']) ?></label>
        <input id="vietqr_account_name" name="vietqr_account_name" type="text" class="form-control" value="<?= e($settings['vietqr_account_name'] ?? '') ?>">
      </div>
    </div>
  </div>

  <div>
    <h2 class="panel-title">Nội dung trang tĩnh</h2>
    <p class="form-hint" style="margin-bottom:14px;">
      Soạn trực quan, chèn icon và hình ảnh bằng thanh công cụ. Để trống sẽ dùng nội dung mặc định sẵn trong code.
      Chèn được biến <code>{{store_name}}</code>, <code>{{hotline}}</code>, <code>{{shipping_fee}}</code>,
      <code>{{free_shipping_threshold}}</code> để tự khớp cấu hình ở trên.
    </p>
    <?php foreach (['about_content', 'policy_content'] as $richKey): ?>
      <div class="form-group" style="margin-top:14px;">
        <label class="form-label"><?= e($fields[$richKey]['label']) ?></label>
        <div class="rich-editor" data-rich-editor>
          <div class="rich-tabs">
            <button type="button" class="rich-tab is-active" data-rich-tab="visual">Trực quan</button>
            <button type="button" class="rich-tab" data-rich-tab="source">Mã nguồn</button>
            <button type="button" class="rich-tab" data-rich-tab="preview">Xem trước</button>
          </div>
          <div class="rich-toolbar" data-rich-toolbar></div>
          <div class="rich-visual prose" data-rich-visual contenteditable="true" aria-label="<?= e($fields[$richKey]['label']) ?>"></div>
          <textarea class="rich-code" data-rich-code hidden aria-label="Mã nguồn <?= e($fields[$richKey]['label']) ?>"></textarea>
          <div class="rich-preview prose" data-rich-preview hidden></div>
          <textarea name="<?= e($richKey) ?>" data-rich-source hidden><?= e(rich_content_to_editor_html((string) ($settings[$richKey] ?? ''))) ?></textarea>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div>
    <button type="submit" class="btn btn-primary">Lưu cài đặt</button>
  </div>
</form>

<script>
window.PAGE_EDITOR = {
  endpoint: <?= json_encode(app_url('admin/upload-page-image.php'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
  base: <?= json_encode(app_url(''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
  csrf: <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
  icons: <?= json_encode(rich_icon_map(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
};
</script>
<?php $editorJs = __DIR__ . '/assets/page-editor.js'; ?>
<script src="<?= e(app_url('admin/assets/page-editor.js') . (is_file($editorJs) ? '?v=' . filemtime($editorJs) : '')) ?>" defer></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
