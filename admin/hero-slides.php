<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_admin();

$pdo = db();

// Tự tạo bảng khi mở trang lần đầu để không bắt buộc chạy migration thủ công.
// File database/migration_hero_slides.sql vẫn được cung cấp cho ai muốn chạy tay.
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS `hero_slides` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `image_url` VARCHAR(255) NOT NULL,
        `alt_text` VARCHAR(255) DEFAULT NULL,
        `sort_order` INT NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_hero_slides_active_sort` (`is_active`, `sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

function hero_slides_all(PDO $pdo): array
{
    return $pdo->query(
        'SELECT id, image_url, alt_text, sort_order, is_active
         FROM hero_slides ORDER BY sort_order ASC, id ASC'
    )->fetchAll();
}

function hero_slide_delete_file(string $imageUrl): void
{
    if (!preg_match('#^/uploads/hero/[A-Za-z0-9._-]+$#', $imageUrl)) {
        return;
    }
    if ($imageUrl === hero_image_path()) {
        return; // File đang được dùng làm ảnh hero đơn trong Cài đặt.
    }
    $file = __DIR__ . '/..' . $imageUrl;
    if (is_file($file)) {
        unlink($file);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'set_fallback' || $action === 'remove_fallback') {
            $oldFallbackPath = hero_image_path();
            $newFallbackPath = null;
            $newFallbackFile = null;
            $errors = [];

            if ($action === 'set_fallback') {
                if (empty($_FILES['fallback_image']['name'])) {
                    $errors[] = 'Hãy chọn 1 ảnh dự phòng.';
                } else {
                    $file = $_FILES['fallback_image'];
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $errors[] = 'Tải ảnh dự phòng lên thất bại.';
                    } elseif ($file['size'] > 3 * 1024 * 1024) {
                        $errors[] = 'Ảnh dự phòng tối đa 3MB.';
                    } else {
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($file['tmp_name']) ?: '';
                        $allowed = [
                            'image/jpeg' => 'jpg',
                            'image/png'  => 'png',
                            'image/webp' => 'webp',
                        ];
                        if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
                            $errors[] = 'Ảnh dự phòng chỉ chấp nhận file JPG, PNG hoặc WebP.';
                        } else {
                            $uploadDir = __DIR__ . '/../uploads/hero';
                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0775, true);
                            }
                            $filename = 'hero-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                            $dest = $uploadDir . '/' . $filename;
                            if (move_uploaded_file($file['tmp_name'], $dest)) {
                                $newFallbackPath = '/uploads/hero/' . $filename;
                                $newFallbackFile = $dest;
                            } else {
                                $errors[] = 'Không thể lưu file ảnh dự phòng tải lên.';
                            }
                        }
                    }
                }
            }

            if ($errors !== []) {
                set_flash('error', implode(' ', $errors));
            } else {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO store_settings (setting_key, setting_value)
                         VALUES (:k, :v)
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
                    );
                    $stmt->execute(['k' => 'hero_image', 'v' => $newFallbackPath ?? '']);

                    // Xóa file dự phòng cũ nếu không còn slide nào dùng chung file đó.
                    if ($oldFallbackPath !== '' && $oldFallbackPath !== $newFallbackPath) {
                        $ref = $pdo->prepare('SELECT COUNT(*) FROM hero_slides WHERE image_url = :image_url');
                        $ref->execute(['image_url' => $oldFallbackPath]);
                        if ((int) $ref->fetchColumn() === 0 && is_file(__DIR__ . '/..' . $oldFallbackPath)) {
                            unlink(__DIR__ . '/..' . $oldFallbackPath);
                        }
                    }
                    set_flash('success', $action === 'set_fallback'
                        ? 'Đã cập nhật ảnh dự phòng cho banner.'
                        : 'Đã xóa ảnh dự phòng, banner sẽ dùng ảnh mặc định khi chưa có slide.');
                } catch (Throwable $e) {
                    if ($newFallbackFile !== null && is_file($newFallbackFile)) {
                        unlink($newFallbackFile);
                    }
                    throw $e;
                }
            }
        } elseif ($action === 'add') {
            $files = [];
            if (!empty($_FILES['hero_images']['name']) && is_array($_FILES['hero_images']['name'])) {
                foreach ($_FILES['hero_images']['name'] as $i => $name) {
                    if ((string) $name === '') {
                        continue;
                    }
                    $files[] = [
                        'name' => (string) $name,
                        'tmp_name' => (string) ($_FILES['hero_images']['tmp_name'][$i] ?? ''),
                        'error' => (int) ($_FILES['hero_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE),
                        'size' => (int) ($_FILES['hero_images']['size'][$i] ?? 0),
                    ];
                }
            }

            $errors = [];
            if ($files === []) {
                $errors[] = 'Hãy chọn ít nhất 1 ảnh slide.';
            }
            if (count($files) > 10) {
                $errors[] = 'Mỗi lần chỉ tải tối đa 10 ảnh slide.';
            }
            $currentCount = (int) $pdo->query('SELECT COUNT(*) FROM hero_slides')->fetchColumn();
            if ($currentCount + count($files) > 20) {
                $errors[] = 'Banner chỉ chứa tối đa 20 ảnh slide. Hãy xóa bớt ảnh cũ trước.';
            }

            $uploaded = []; // [ ['path' => '/uploads/hero/...', 'file' => '/abs/path'], ... ]
            if ($errors === []) {
                $allowed = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];
                $uploadDir = __DIR__ . '/../uploads/hero';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                foreach ($files as $file) {
                    $label = basename($file['name']);
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $errors[] = 'Tải ảnh "' . $label . '" lên thất bại.';
                        continue;
                    }
                    if ($file['size'] > 3 * 1024 * 1024) {
                        $errors[] = 'Ảnh "' . $label . '" vượt quá 3MB.';
                        continue;
                    }
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']) ?: '';
                    if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
                        $errors[] = 'Ảnh "' . $label . '" không phải JPG, PNG hoặc WebP hợp lệ.';
                        continue;
                    }
                    $filename = 'slide-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
                    $dest = $uploadDir . '/' . $filename;
                    if (!move_uploaded_file($file['tmp_name'], $dest)) {
                        $errors[] = 'Không thể lưu ảnh "' . $label . '".';
                        continue;
                    }
                    $uploaded[] = ['path' => '/uploads/hero/' . $filename, 'file' => $dest];
                }
            }

            if ($errors !== []) {
                foreach ($uploaded as $item) {
                    if (is_file($item['file'])) {
                        unlink($item['file']);
                    }
                }
                set_flash('error', implode(' ', $errors));
            } else {
                $altText = trim((string) ($_POST['alt_text'] ?? ''));
                if ($altText === '') {
                    $altText = 'Đặc sản Châu Đốc — An Giang';
                }
                $altText = mb_substr($altText, 0, 255);
                $nextSort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM hero_slides')->fetchColumn();
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare(
                        'INSERT INTO hero_slides (image_url, alt_text, sort_order, is_active)
                         VALUES (:image_url, :alt_text, :sort_order, 1)'
                    );
                    foreach ($uploaded as $item) {
                        $nextSort++;
                        $stmt->execute([
                            'image_url' => $item['path'],
                            'alt_text' => $altText,
                            'sort_order' => $nextSort,
                        ]);
                    }
                    $pdo->commit();
                    set_flash('success', 'Đã thêm ' . count($uploaded) . ' ảnh slide vào banner trang chủ.');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    foreach ($uploaded as $item) {
                        if (is_file($item['file'])) {
                            unlink($item['file']);
                        }
                    }
                    throw $e;
                }
            }
        } elseif ($action === 'update' && $id > 0) {
            $altText = mb_substr(trim((string) ($_POST['alt_text'] ?? '')), 0, 255);
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $stmt = $pdo->prepare(
                'UPDATE hero_slides SET alt_text = :alt_text, sort_order = :sort_order WHERE id = :id'
            );
            $stmt->execute(['alt_text' => $altText, 'sort_order' => $sortOrder, 'id' => $id]);
            set_flash('success', 'Đã cập nhật ảnh slide.');
        } elseif ($action === 'toggle' && $id > 0) {
            $stmt = $pdo->prepare('UPDATE hero_slides SET is_active = 1 - is_active WHERE id = :id');
            $stmt->execute(['id' => $id]);
            set_flash('success', 'Đã thay đổi trạng thái hiển thị của ảnh slide.');
        } elseif (($action === 'move_up' || $action === 'move_down') && $id > 0) {
            $slides = hero_slides_all($pdo);
            $ids = array_map(static fn(array $s): int => (int) $s['id'], $slides);
            $pos = array_search($id, $ids, true);
            $swapWith = $action === 'move_up' ? $pos - 1 : $pos + 1;
            if ($pos !== false && $swapWith >= 0 && $swapWith < count($ids)) {
                [$ids[$pos], $ids[$swapWith]] = [$ids[$swapWith], $ids[$pos]];
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE hero_slides SET sort_order = :sort_order WHERE id = :id');
                foreach ($ids as $i => $slideId) {
                    $stmt->execute(['sort_order' => $i + 1, 'id' => $slideId]);
                }
                $pdo->commit();
                set_flash('success', 'Đã thay đổi thứ tự ảnh slide.');
            }
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $pdo->prepare('SELECT image_url FROM hero_slides WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $imageUrl = (string) ($stmt->fetchColumn() ?: '');
            $del = $pdo->prepare('DELETE FROM hero_slides WHERE id = :id');
            $del->execute(['id' => $id]);
            if ($imageUrl !== '') {
                hero_slide_delete_file($imageUrl);
            }
            set_flash('success', 'Đã xóa ảnh slide khỏi banner.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Không thể xử lý ảnh slide. Vui lòng thử lại.');
    }

    header('Location: ' . app_url('admin/hero-slides.php'));
    exit;
}

$slides = hero_slides_all($pdo);
$activeCount = count(array_filter($slides, static fn(array $s): bool => (int) $s['is_active'] === 1));
$adminTitle = 'Ảnh slide banner';
$adminActive = 'hero-slides';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <h1 class="admin-page-title">Ảnh slide banner trang chủ</h1>
    <p class="section-subtitle">
      Thêm nhiều ảnh để banner tự chuyển động, có nút điều hướng trái/phải và chấm chọn ảnh.
      Hiện có <?= e(count($slides)) ?> ảnh, trong đó <?= e($activeCount) ?> ảnh đang hiển thị.
      <?php if ($activeCount === 0): ?>
        Chưa có slide nào đang hiển thị nên trang chủ đang dùng ảnh dự phòng ở khung phía dưới.
      <?php elseif ($activeCount === 1): ?>
        Chỉ có 1 slide đang hiển thị nên banner chưa chuyển động; thêm ít nhất 1 ảnh nữa để bật slider.
      <?php endif; ?>
    </p>
  </div>
</div>

<form method="post" enctype="multipart/form-data" class="panel" style="display:flex;flex-direction:column;gap:14px;margin-bottom:20px;">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <h2 class="panel-title">Thêm ảnh slide mới</h2>
  <div class="form-group">
    <label class="form-label" for="hero_images">Chọn ảnh (có thể chọn nhiều ảnh cùng lúc, tối đa 10 ảnh/lần)</label>
    <input id="hero_images" name="hero_images[]" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" multiple required>
    <p class="section-subtitle" style="margin-top:6px;">
      JPG, PNG hoặc WebP, mỗi ảnh tối đa 3MB. Khuyến nghị kích thước 1920 × 832 px
      (tỷ lệ 1200 × 520) và dùng cùng một tỷ lệ cho mọi ảnh để banner không bị khoảng trống.
    </p>
  </div>
  <div class="form-group">
    <label class="form-label" for="alt_text">Mô tả ảnh (alt text, áp dụng cho các ảnh vừa chọn)</label>
    <input id="alt_text" name="alt_text" type="text" class="form-control" maxlength="255" placeholder="Đặc sản Châu Đốc — An Giang">
  </div>
  <div>
    <button type="submit" class="btn btn-primary">Thêm vào banner</button>
  </div>
</form>

<div class="panel" style="display:flex;flex-direction:column;gap:14px;margin-bottom:20px;">
  <h2 class="panel-title">Ảnh dự phòng khi chưa có slide</h2>
  <img src="<?= e(hero_image_url()) ?>" alt="Ảnh dự phòng của banner hiện tại"
       style="width:100%;height:auto;aspect-ratio:1200/520;object-fit:contain;background:#fdf9f3;border:1px solid var(--border);border-radius:var(--radius-lg);">
  <p class="section-subtitle">
    <?= hero_image_path() !== '' ? 'Đang dùng ảnh dự phòng đã tải lên.' : 'Đang dùng ảnh mặc định đi kèm source.' ?>
    Ảnh này chỉ hiển thị khi không có slide nào đang bật; khi đã có slide, trang chủ ưu tiên slider phía trên.
  </p>
  <form method="post" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="set_fallback">
    <div class="form-group">
      <label class="form-label" for="fallback_image">Đổi ảnh dự phòng (JPG, PNG hoặc WebP, tối đa 3MB)</label>
      <input id="fallback_image" name="fallback_image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" required>
    </div>
    <div>
      <button type="submit" class="btn btn-outline">Lưu ảnh dự phòng</button>
    </div>
  </form>
  <?php if (hero_image_path() !== ''): ?>
    <form method="post" onsubmit="return confirm('Xóa ảnh dự phòng và quay về ảnh mặc định?');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="remove_fallback">
      <button type="submit" class="btn btn-outline btn-sm">Xóa ảnh dự phòng, dùng ảnh mặc định</button>
    </form>
  <?php endif; ?>
</div>

<?php if ($slides === []): ?>
  <div class="panel">
    <p class="section-subtitle">Chưa có ảnh slide nào. Hãy thêm ảnh đầu tiên ở khung phía trên.</p>
  </div>
<?php else: ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;">
    <?php foreach ($slides as $index => $slide): ?>
      <div class="panel" style="display:flex;flex-direction:column;gap:12px;">
        <img src="<?= e(app_url(ltrim((string) $slide['image_url'], '/'))) ?>"
             alt="<?= e($slide['alt_text'] ?? '') ?>"
             style="width:100%;height:auto;aspect-ratio:1200/520;object-fit:contain;background:#fdf9f3;border:1px solid var(--border);border-radius:var(--radius-lg);<?= (int) $slide['is_active'] === 1 ? '' : 'opacity:.45;' ?>">
        <p class="section-subtitle">
          #<?= e($index + 1) ?> · <?= (int) $slide['is_active'] === 1 ? 'Đang hiển thị' : 'Đang ẩn' ?>
        </p>

        <form method="post" style="display:flex;flex-direction:column;gap:10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= e((int) $slide['id']) ?>">
          <div class="form-group">
            <label class="form-label">Mô tả ảnh (alt text)</label>
            <input type="text" name="alt_text" class="form-control" maxlength="255" value="<?= e($slide['alt_text'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Thứ tự</label>
            <input type="number" name="sort_order" class="form-control" value="<?= e((int) $slide['sort_order']) ?>">
          </div>
          <div>
            <button type="submit" class="btn btn-outline btn-sm">Lưu mô tả &amp; thứ tự</button>
          </div>
        </form>

        <div style="display:flex;flex-wrap:wrap;gap:8px;">
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="move_up">
            <input type="hidden" name="id" value="<?= e((int) $slide['id']) ?>">
            <button type="submit" class="btn btn-outline btn-sm" <?= $index === 0 ? 'disabled' : '' ?>>← Lên trước</button>
          </form>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="move_down">
            <input type="hidden" name="id" value="<?= e((int) $slide['id']) ?>">
            <button type="submit" class="btn btn-outline btn-sm" <?= $index === count($slides) - 1 ? 'disabled' : '' ?>>Xuống sau →</button>
          </form>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= e((int) $slide['id']) ?>">
            <button type="submit" class="btn btn-outline btn-sm"><?= (int) $slide['is_active'] === 1 ? 'Ẩn ảnh' : 'Hiện ảnh' ?></button>
          </form>
          <form method="post" class="inline-form" onsubmit="return confirm('Xóa ảnh slide này khỏi banner?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= e((int) $slide['id']) ?>">
            <button type="submit" class="btn btn-outline btn-sm">Xóa</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
