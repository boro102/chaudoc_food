<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_admin();

$pdo = db();

// Toggle active / hide category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_category_id'])) {
    require_csrf();
    $cid = (int) $_POST['toggle_category_id'];
    $newStatus = ((int) ($_POST['new_status'] ?? 0)) === 1 ? 1 : 0;
    $upd = $pdo->prepare('UPDATE categories SET is_active = :st WHERE id = :id');
    $upd->execute(['st' => $newStatus, 'id' => $cid]);
    set_flash('success', $newStatus === 1 ? 'Đã hiện danh mục trên trang bán hàng.' : 'Đã ẩn danh mục khỏi trang bán hàng.');
    header('Location: ' . app_url('admin/categories.php'));
    exit;
}

// Create / Update category
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editing = $stmt->fetch() ?: null;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    require_csrf();
    $cid = (int) ($_POST['category_id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $slugInput = trim((string) ($_POST['slug'] ?? ''));
    $slug = $slugInput !== '' ? make_slug($slugInput) : make_slug($name);
    $description = trim((string) ($_POST['description'] ?? ''));
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $imageUrl = trim((string) ($_POST['existing_image_url'] ?? ''));

    if (mb_strlen($name, 'UTF-8') < 2) {
        $errors[] = 'Tên danh mục không được để trống.';
    }

    // Optional image upload validation
    if (!empty($_FILES['category_image']['name'])) {
        $file = $_FILES['category_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Tải ảnh danh mục thất bại.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ảnh danh mục tối đa 2MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']) ?: '';
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.';
            } else {
                $uploadDir = __DIR__ . '/../uploads/categories';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $filename = $slug . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $allowed[$mime];
                $dest = $uploadDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $imageUrl = '/uploads/categories/' . $filename;
                } else {
                    $errors[] = 'Không thể lưu file ảnh tải lên.';
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            if ($cid > 0) {
                $upd = $pdo->prepare(
                    'UPDATE categories
                     SET name = :name, slug = :slug, description = :desc,
                         image_url = :img, sort_order = :sort, is_active = :active
                     WHERE id = :id'
                );
                $upd->execute([
                    'name'   => $name,
                    'slug'   => $slug,
                    'desc'   => $description !== '' ? $description : null,
                    'img'    => $imageUrl !== '' ? $imageUrl : null,
                    'sort'   => $sortOrder,
                    'active' => $isActive,
                    'id'     => $cid,
                ]);
                set_flash('success', 'Đã cập nhật danh mục thành công.');
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO categories (name, slug, description, image_url, sort_order, is_active)
                     VALUES (:name, :slug, :desc, :img, :sort, :active)'
                );
                $ins->execute([
                    'name'   => $name,
                    'slug'   => $slug,
                    'desc'   => $description !== '' ? $description : null,
                    'img'    => $imageUrl !== '' ? $imageUrl : '/uploads/categories/mam-chau-doc.svg',
                    'sort'   => $sortOrder,
                    'active' => $isActive,
                ]);
                set_flash('success', 'Đã thêm danh mục mới thành công.');
            }
            header('Location: ' . app_url('admin/categories.php'));
            exit;
        } catch (Throwable $e) {
            $errors[] = 'Không thể lưu danh mục (kiểm tra slug có bị trùng không).';
        }
    }
}

$categories = $pdo->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c
     ORDER BY c.sort_order ASC, c.id ASC'
)->fetchAll();

$adminTitle = 'Quản lý danh mục';
$adminActive = 'categories';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <h1 class="admin-page-title">Danh mục (<?= count($categories) ?>)</h1>
    <p class="section-subtitle">Thêm, sửa, sắp xếp thứ tự hoặc ẩn/hiện danh mục hiển thị trên trang chủ.</p>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-warning" style="margin-bottom: 16px;">
    <ul style="list-style: disc; padding-left: 18px;">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="two-col-layout" style="margin-top: 0;">
  <!-- Danh sách danh mục -->
  <div class="table-wrap">
    <table class="admin-table" style="min-width: 560px;">
      <thead>
        <tr>
          <th>Ảnh</th>
          <th>Tên danh mục</th>
          <th>SP</th>
          <th>Thứ tự</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($categories)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">Chưa có danh mục nào.</td></tr>
        <?php else: ?>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td>
                <?php $img = $c['image_url'] ?: '/uploads/categories/mam-chau-doc.svg'; ?>
                <img src="<?= e(app_url(ltrim($img, '/'))) ?>" alt="" class="admin-thumb" width="48" height="48">
              </td>
              <td>
                <strong><?= e($c['name']) ?></strong>
                <div><small style="color:var(--text-muted);">/<?= e($c['slug']) ?></small></div>
              </td>
              <td class="tabular-nums"><?= (int) $c['product_count'] ?></td>
              <td class="tabular-nums"><?= (int) $c['sort_order'] ?></td>
              <td>
                <?php if ((int) $c['is_active'] === 1): ?>
                  <span class="badge badge-success">Đang hiện</span>
                <?php else: ?>
                  <span class="badge badge-warning">Đang ẩn</span>
                <?php endif; ?>
              </td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <a href="<?= e(app_url('admin/categories.php?edit=' . (int) $c['id'])) ?>" class="btn btn-outline btn-sm">Sửa</a>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="toggle_category_id" value="<?= (int) $c['id'] ?>">
                    <input type="hidden" name="new_status" value="<?= (int) $c['is_active'] === 1 ? 0 : 1 ?>">
                    <button type="submit" class="btn btn-ghost btn-sm">
                      <?= (int) $c['is_active'] === 1 ? 'Ẩn' : 'Hiện' ?>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Form thêm / sửa danh mục -->
  <div class="panel sticky-summary">
    <h2 class="panel-title"><?= $editing ? 'Sửa danh mục: ' . e($editing['name']) : 'Thêm danh mục mới' ?></h2>
    <form method="post" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
      <?= csrf_field() ?>
      <input type="hidden" name="save_category" value="1">
      <input type="hidden" name="category_id" value="<?= (int) ($editing['id'] ?? 0) ?>">
      <input type="hidden" name="existing_image_url" value="<?= e($editing['image_url'] ?? '') ?>">

      <div class="form-group">
        <label for="cat_name" class="form-label">Tên danh mục <span class="req">*</span></label>
        <input id="cat_name" name="name" type="text" class="form-control" value="<?= e($editing['name'] ?? '') ?>" placeholder="Ví dụ: Nước mắm &amp; Gia vị" required>
      </div>

      <div class="form-group">
        <label for="cat_slug" class="form-label">Slug URL (tự sinh nếu bỏ trống)</label>
        <input id="cat_slug" name="slug" type="text" class="form-control" value="<?= e($editing['slug'] ?? '') ?>" placeholder="nuoc-mam-gia-vi">
      </div>

      <div class="form-group">
        <label for="cat_desc" class="form-label">Mô tả ngắn</label>
        <textarea id="cat_desc" name="description" class="form-control" rows="3" placeholder="Mô tả ngắn hiển thị dưới tiêu đề danh mục..."><?= e($editing['description'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label for="cat_sort" class="form-label">Thứ tự hiển thị</label>
        <input id="cat_sort" name="sort_order" type="number" class="form-control" value="<?= (int) ($editing['sort_order'] ?? 0) ?>">
      </div>

      <div class="form-group">
        <label for="cat_image" class="form-label">Ảnh danh mục (JPG/PNG/WebP, ≤ 2MB)</label>
        <input id="cat_image" name="category_image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp">
        <?php if (!empty($editing['image_url'])): ?>
          <img src="<?= e(app_url(ltrim($editing['image_url'], '/'))) ?>" alt="" class="admin-thumb" style="margin-top:8px;width:64px;height:48px;">
        <?php endif; ?>
      </div>

      <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;">
        <input type="checkbox" name="is_active" value="1" <?= !isset($editing['is_active']) || (int) $editing['is_active'] === 1 ? 'checked' : '' ?>> Hiển thị trên cửa hàng
      </label>

      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Lưu cập nhật' : 'Thêm danh mục' ?></button>
        <?php if ($editing): ?>
          <a href="<?= e(app_url('admin/categories.php')) ?>" class="btn btn-outline">Hủy</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
