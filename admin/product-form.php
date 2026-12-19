<?php
declare(strict_types=1);

$adminActive = 'products';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_admin();

$pdo = db();
$id = (int) ($_GET['id'] ?? $_POST['product_id'] ?? 0);
$isEdit = $id > 0;
$categories = db_get_categories(false);

$product = [
    'id' => 0,
    'category_id' => $categories[0]['id'] ?? 1,
    'name' => '',
    'slug' => '',
    'short_description' => '',
    'description' => '',
    'origin' => 'Châu Đốc, An Giang',
    'storage_instructions' => '',
    'shelf_life' => '',
    'is_featured' => 0,
    'is_bestseller' => 0,
    'is_active' => 1,
    'sort_order' => 0,
];
$variants = [
    ['id' => 0, 'label' => '500g', 'weight_grams' => 500, 'sku' => '', 'price' => 0, 'compare_at_price' => '', 'stock_qty' => 20, 'is_active' => 1],
    ['id' => 0, 'label' => '1kg', 'weight_grams' => 1000, 'sku' => '', 'price' => 0, 'compare_at_price' => '', 'stock_qty' => 10, 'is_active' => 1],
];
$images = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        set_flash('error', 'Không tìm thấy sản phẩm.');
        header('Location: ' . app_url('admin/products.php'));
        exit;
    }
    $product = $found;

    $vStmt = $pdo->prepare('SELECT * FROM product_variants WHERE product_id = :pid ORDER BY sort_order ASC, id ASC');
    $vStmt->execute(['pid' => $id]);
    $existingVars = $vStmt->fetchAll();
    if (!empty($existingVars)) {
        $variants = $existingVars;
    }

    $iStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC, sort_order ASC, id ASC');
    $iStmt->execute(['pid' => $id]);
    $images = $iStmt->fetchAll();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $name = trim((string) ($_POST['name'] ?? ''));
    $slug = trim((string) ($_POST['slug'] ?? ''));
    if ($slug === '') {
        $slug = make_slug($name);
    } else {
        $slug = make_slug($slug);
    }
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $shortDesc = trim((string) ($_POST['short_description'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $origin = trim((string) ($_POST['origin'] ?? 'Châu Đốc, An Giang'));
    $storage = trim((string) ($_POST['storage_instructions'] ?? ''));
    $shelfLife = trim((string) ($_POST['shelf_life'] ?? ''));
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isBestseller = isset($_POST['is_bestseller']) ? 1 : 0;
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);

    if (mb_strlen($name, 'UTF-8') < 2) {
        $errors[] = 'Tên sản phẩm không được để trống.';
    }
    if ($categoryId <= 0) {
        $errors[] = 'Vui lòng chọn danh mục hợp lệ.';
    }

    // Parse variants
    $postedLabels = $_POST['variant_label'] ?? [];
    $postedIds = $_POST['variant_id'] ?? [];
    $postedWeights = $_POST['variant_weight'] ?? [];
    $postedSkus = $_POST['variant_sku'] ?? [];
    $postedPrices = $_POST['variant_price'] ?? [];
    $postedCompare = $_POST['variant_compare'] ?? [];
    $postedStocks = $_POST['variant_stock'] ?? [];
    $postedActive = $_POST['variant_active'] ?? [];

    $cleanVariants = [];
    for ($i = 0; $i < count($postedLabels); $i++) {
        $label = trim((string) ($postedLabels[$i] ?? ''));
        $price = (int) ($postedPrices[$i] ?? 0);
        if ($label === '' && $price <= 0) {
            continue;
        }
        if ($label === '' || $price <= 0) {
            $errors[] = 'Mỗi biến thể cần có nhãn quy cách (vd: 500g) và giá bán lớn hơn 0.';
            continue;
        }
        $sku = strtoupper(trim((string) ($postedSkus[$i] ?? '')));
        if ($sku === '') {
            $sku = strtoupper(substr(str_replace('-', '', $slug), 0, 8)) . '-' . strtoupper(make_slug($label)) . '-' . random_int(10, 99);
        }
        $cmpRaw = trim((string) ($postedCompare[$i] ?? ''));
        $cleanVariants[] = [
            'id' => (int) ($postedIds[$i] ?? 0),
            'label' => $label,
            'weight_grams' => max(1, (int) ($postedWeights[$i] ?? 500)),
            'sku' => $sku,
            'price' => $price,
            'compare_at_price' => ($cmpRaw !== '' && (int) $cmpRaw > 0) ? (int) $cmpRaw : null,
            'stock_qty' => max(0, (int) ($postedStocks[$i] ?? 0)),
            'sort_order' => $i + 1,
            'is_active' => isset($postedActive[$i]) ? 1 : 0,
        ];
    }

    if (empty($cleanVariants)) {
        $errors[] = 'Sản phẩm cần ít nhất 1 biến thể hợp lệ.';
    }

    // Optional image upload validation
    $uploadedImagePath = null;
    if (!empty($_FILES['product_image']['name'])) {
        $file = $_FILES['product_image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Tải ảnh lên thất bại.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ảnh tải lên tối đa 2MB.';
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
                $uploadDir = __DIR__ . '/../uploads/products';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $filename = $slug . '-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $allowed[$mime];
                $dest = $uploadDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    $uploadedImagePath = '/uploads/products/' . $filename;
                } else {
                    $errors[] = 'Không thể lưu file ảnh tải lên.';
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                $upd = $pdo->prepare(
                    'UPDATE products
                     SET category_id = :cat_id, name = :name, slug = :slug,
                         short_description = :short_desc, description = :desc,
                         origin = :origin, storage_instructions = :storage, shelf_life = :shelf,
                         is_featured = :featured, is_bestseller = :bestseller, is_active = :active, sort_order = :sort
                     WHERE id = :id'
                );
                $upd->execute([
                    'cat_id'     => $categoryId,
                    'name'       => $name,
                    'slug'       => $slug,
                    'short_desc' => $shortDesc,
                    'desc'       => $description,
                    'origin'     => $origin,
                    'storage'    => $storage,
                    'shelf'      => $shelfLife,
                    'featured'   => $isFeatured,
                    'bestseller' => $isBestseller,
                    'active'     => $isActive,
                    'sort'       => $sortOrder,
                    'id'         => $id,
                ]);
                $productId = $id;
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO products (
                        category_id, name, slug, short_description, description,
                        origin, storage_instructions, shelf_life,
                        is_featured, is_bestseller, is_active, sort_order
                    ) VALUES (
                        :cat_id, :name, :slug, :short_desc, :desc,
                        :origin, :storage, :shelf,
                        :featured, :bestseller, :active, :sort
                    )'
                );
                $ins->execute([
                    'cat_id'     => $categoryId,
                    'name'       => $name,
                    'slug'       => $slug,
                    'short_desc' => $shortDesc,
                    'desc'       => $description,
                    'origin'     => $origin,
                    'storage'    => $storage,
                    'shelf'      => $shelfLife,
                    'featured'   => $isFeatured,
                    'bestseller' => $isBestseller,
                    'active'     => $isActive,
                    'sort'       => $sortOrder,
                ]);
                $productId = (int) $pdo->lastInsertId();
            }

            // Upsert variants
            $updVar = $pdo->prepare(
                'UPDATE product_variants
                 SET sku = :sku, label = :label, weight_grams = :weight, price = :price,
                     compare_at_price = :cmp, stock_qty = :stock, sort_order = :sort, is_active = :active
                 WHERE id = :id AND product_id = :pid'
            );
            $insVar = $pdo->prepare(
                'INSERT INTO product_variants (product_id, sku, label, weight_grams, price, compare_at_price, stock_qty, sort_order, is_active)
                 VALUES (:pid, :sku, :label, :weight, :price, :cmp, :stock, :sort, :active)'
            );

            foreach ($cleanVariants as $v) {
                if ($v['id'] > 0 && $isEdit) {
                    $updVar->execute([
                        'sku'    => $v['sku'],
                        'label'  => $v['label'],
                        'weight' => $v['weight_grams'],
                        'price'  => $v['price'],
                        'cmp'    => $v['compare_at_price'],
                        'stock'  => $v['stock_qty'],
                        'sort'   => $v['sort_order'],
                        'active' => $v['is_active'],
                        'id'     => $v['id'],
                        'pid'    => $productId,
                    ]);
                } else {
                    $insVar->execute([
                        'pid'    => $productId,
                        'sku'    => $v['sku'],
                        'label'  => $v['label'],
                        'weight' => $v['weight_grams'],
                        'price'  => $v['price'],
                        'cmp'    => $v['compare_at_price'],
                        'stock'  => $v['stock_qty'],
                        'sort'   => $v['sort_order'],
                        'active' => $v['is_active'],
                    ]);
                }
            }

            if ($uploadedImagePath !== null) {
                $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = :pid')->execute(['pid' => $productId]);
                $pdo->prepare(
                    'INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order)
                     VALUES (:pid, :url, :alt, 1, 1)'
                )->execute([
                    'pid' => $productId,
                    'url' => $uploadedImagePath,
                    'alt' => $name,
                ]);
            }

            $pdo->commit();
            set_flash('success', $isEdit ? 'Đã cập nhật sản phẩm và biến thể.' : 'Đã thêm sản phẩm mới thành công.');
            header('Location: ' . app_url('admin/product-form.php?id=' . $productId));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Không thể lưu sản phẩm (kiểm tra slug hoặc SKU có bị trùng không).';
        }
    }
}

$adminTitle = $isEdit ? 'Sửa sản phẩm' : 'Thêm sản phẩm';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <h1 class="admin-page-title"><?= $isEdit ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?></h1>
  <a href="<?= e(app_url('admin/products.php')) ?>" class="btn btn-outline btn-sm">← Danh sách sản phẩm</a>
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

<form method="post" enctype="multipart/form-data" class="panel" style="display:flex;flex-direction:column;gap:18px;">
  <?= csrf_field() ?>
  <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

  <div class="form-grid form-grid-2">
    <div class="form-group">
      <label class="form-label" for="name">Tên sản phẩm <span class="req">*</span></label>
      <input id="name" name="name" type="text" class="form-control" value="<?= e($product['name']) ?>" required>
    </div>

    <div class="form-group">
      <label class="form-label" for="slug">Slug URL (tự sinh nếu bỏ trống)</label>
      <input id="slug" name="slug" type="text" class="form-control" value="<?= e($product['slug']) ?>" placeholder="vd: mam-ca-linh-chau-doc">
    </div>
  </div>

  <div class="form-grid form-grid-3">
    <div class="form-group">
      <label class="form-label" for="category_id">Danh mục <span class="req">*</span></label>
      <select id="category_id" name="category_id" class="form-control" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="origin">Xuất xứ</label>
      <input id="origin" name="origin" type="text" class="form-control" value="<?= e($product['origin']) ?>">
    </div>

    <div class="form-group">
      <label class="form-label" for="sort_order">Thứ tự hiển thị</label>
      <input id="sort_order" name="sort_order" type="number" class="form-control" value="<?= (int) $product['sort_order'] ?>">
    </div>
  </div>

  <div class="form-group">
    <label class="form-label" for="short_description">Mô tả ngắn</label>
    <input id="short_description" name="short_description" type="text" class="form-control" value="<?= e($product['short_description']) ?>">
  </div>

  <div class="form-group">
    <label class="form-label" for="description">Mô tả chi tiết</label>
    <textarea id="description" name="description" class="form-control" rows="4"><?= e($product['description']) ?></textarea>
  </div>

  <div class="form-grid form-grid-2">
    <div class="form-group">
      <label class="form-label" for="shelf_life">Hạn sử dụng</label>
      <input id="shelf_life" name="shelf_life" type="text" class="form-control" value="<?= e($product['shelf_life']) ?>">
    </div>
    <div class="form-group">
      <label class="form-label" for="storage_instructions">Hướng dẫn bảo quản</label>
      <input id="storage_instructions" name="storage_instructions" type="text" class="form-control" value="<?= e($product['storage_instructions']) ?>">
    </div>
  </div>

  <div style="display:flex;flex-wrap:wrap;gap:18px;">
    <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;">
      <input type="checkbox" name="is_active" value="1" <?= (int) $product['is_active'] === 1 ? 'checked' : '' ?>> Hiển thị bán
    </label>
    <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;">
      <input type="checkbox" name="is_featured" value="1" <?= (int) $product['is_featured'] === 1 ? 'checked' : '' ?>> Nổi bật
    </label>
    <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;">
      <input type="checkbox" name="is_bestseller" value="1" <?= (int) $product['is_bestseller'] === 1 ? 'checked' : '' ?>> Bán chạy
    </label>
  </div>

  <div class="form-group">
    <label class="form-label" for="product_image">Tải ảnh chính mới (JPG/PNG/WebP, tối đa 2MB)</label>
    <input id="product_image" name="product_image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($images)): ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px;">
        <?php foreach ($images as $img): ?>
          <img src="<?= e(app_url(ltrim($img['image_url'], '/'))) ?>" alt="" class="admin-thumb" width="56" height="56" style="width:56px;height:56px;">
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div>
    <h2 class="panel-title">Biến thể / Trọng lượng &amp; Giá</h2>
    <?php foreach ($variants as $idx => $v): ?>
      <div class="variant-row-card">
        <input type="hidden" name="variant_id[<?= $idx ?>]" value="<?= (int) $v['id'] ?>">
        <div class="variant-grid">
          <div class="form-group">
            <label class="form-label">Quy cách</label>
            <input name="variant_label[<?= $idx ?>]" type="text" class="form-control" value="<?= e($v['label']) ?>" placeholder="500g">
          </div>
          <div class="form-group">
            <label class="form-label">Khối lượng (g)</label>
            <input name="variant_weight[<?= $idx ?>]" type="number" class="form-control" value="<?= (int) $v['weight_grams'] ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Mã SKU</label>
            <input name="variant_sku[<?= $idx ?>]" type="text" class="form-control" value="<?= e($v['sku']) ?>" placeholder="MCL-500G">
          </div>
          <div class="form-group">
            <label class="form-label">Giá bán (đ)</label>
            <input name="variant_price[<?= $idx ?>]" type="number" class="form-control" value="<?= (int) $v['price'] ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Giá gốc (đ)</label>
            <input name="variant_compare[<?= $idx ?>]" type="number" class="form-control" value="<?= e($v['compare_at_price'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Tồn kho</label>
            <input name="variant_stock[<?= $idx ?>]" type="number" class="form-control" value="<?= (int) $v['stock_qty'] ?>">
          </div>
        </div>
        <label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:0.86rem;font-weight:600;cursor:pointer;">
          <input type="checkbox" name="variant_active[<?= $idx ?>]" value="1" <?= (int) $v['is_active'] === 1 ? 'checked' : '' ?>> Đang bán biến thể này
        </label>
      </div>
    <?php endforeach; ?>
    <p class="form-hint">Để thêm 1 biến thể mới nữa, bạn có thể điền vào ô trống bên dưới:</p>
    <?php $nextIdx = count($variants); ?>
    <div class="variant-row-card" style="background: var(--bg-surface); border-style: dashed;">
      <input type="hidden" name="variant_id[<?= $nextIdx ?>]" value="0">
      <div class="variant-grid">
        <div class="form-group">
          <label class="form-label">Quy cách mới</label>
          <input name="variant_label[<?= $nextIdx ?>]" type="text" class="form-control" placeholder="vd: 250g">
        </div>
        <div class="form-group">
          <label class="form-label">Khối lượng (g)</label>
          <input name="variant_weight[<?= $nextIdx ?>]" type="number" class="form-control" value="250">
        </div>
        <div class="form-group">
          <label class="form-label">Mã SKU</label>
          <input name="variant_sku[<?= $nextIdx ?>]" type="text" class="form-control" placeholder="Tự sinh nếu trống">
        </div>
        <div class="form-group">
          <label class="form-label">Giá bán (đ)</label>
          <input name="variant_price[<?= $nextIdx ?>]" type="number" class="form-control" placeholder="0">
        </div>
        <div class="form-group">
          <label class="form-label">Giá gốc (đ)</label>
          <input name="variant_compare[<?= $nextIdx ?>]" type="number" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Tồn kho</label>
          <input name="variant_stock[<?= $nextIdx ?>]" type="number" class="form-control" value="20">
        </div>
      </div>
      <input type="hidden" name="variant_active[<?= $nextIdx ?>]" value="1">
    </div>
  </div>

  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo sản phẩm' ?></button>
    <a href="<?= e(app_url('admin/products.php')) ?>" class="btn btn-outline">Hủy</a>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
