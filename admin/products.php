<?php
declare(strict_types=1);

$adminTitle = 'Quản lý sản phẩm';
$adminActive = 'products';
require __DIR__ . '/includes/header.php';

$pdo = db();

// Toggle active / hide product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_product_id'])) {
    require_csrf();
    $pid = (int) $_POST['toggle_product_id'];
    $newStatus = ((int) ($_POST['new_status'] ?? 0)) === 1 ? 1 : 0;
    $upd = $pdo->prepare('UPDATE products SET is_active = :st WHERE id = :id');
    $upd->execute(['st' => $newStatus, 'id' => $pid]);
    set_flash('success', $newStatus === 1 ? 'Đã hiện sản phẩm trên trang bán hàng.' : 'Đã ẩn sản phẩm khỏi trang bán hàng.');
    header('Location: ' . app_url('admin/products.php'));
    exit;
}

$categories = db_get_categories(false);
$filterCat = (int) ($_GET['category_id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));

$where = [];
$params = [];
if ($filterCat > 0) {
    $where[] = 'p.category_id = :cat_id';
    $params['cat_id'] = $filterCat;
}
if ($q !== '') {
    $where[] = '(p.name LIKE :q OR p.slug LIKE :q2)';
    $params['q'] = '%' . $q . '%';
    $params['q2'] = '%' . $q . '%';
}

$sql = 'SELECT p.*, c.name AS category_name,
               (SELECT image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image,
               (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1) AS variant_count,
               (SELECT MIN(price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1) AS min_price,
               (SELECT COALESCE(SUM(stock_qty), 0) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1) AS total_stock
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.sort_order ASC, p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="admin-page-header">
  <h1 class="admin-page-title">Sản phẩm (<?= count($products) ?>)</h1>
  <a href="<?= e(app_url('admin/product-form.php')) ?>" class="btn btn-primary btn-sm">+ Thêm sản phẩm mới</a>
</div>

<form method="get" class="admin-filters">
  <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Tìm tên sản phẩm...">
  <select name="category_id" class="form-control">
    <option value="0">Tất cả danh mục</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= $filterCat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-outline btn-sm">Lọc</button>
</form>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Ảnh</th>
        <th>Sản phẩm</th>
        <th>Danh mục</th>
        <th>Giá thấp nhất</th>
        <th>Biến thể</th>
        <th>Tồn kho</th>
        <th>Trạng thái</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($products)): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">Không có sản phẩm nào.</td></tr>
      <?php else: ?>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <?php $img = $p['primary_image'] ?: '/uploads/products/mam-ca-linh.svg'; ?>
              <img src="<?= e(app_url(ltrim($img, '/'))) ?>" alt="" class="admin-thumb" width="48" height="48">
            </td>
            <td>
              <strong><?= e($p['name']) ?></strong>
              <div><small style="color:var(--text-muted);">/<?= e($p['slug']) ?></small></div>
            </td>
            <td><?= e($p['category_name'] ?? '—') ?></td>
            <td class="tabular-nums"><strong><?= e(format_price((int) ($p['min_price'] ?? 0))) ?></strong></td>
            <td><?= (int) $p['variant_count'] ?></td>
            <td class="tabular-nums"><?= (int) $p['total_stock'] ?></td>
            <td>
              <?php if ((int) $p['is_active'] === 1): ?>
                <span class="badge badge-success">Đang bán</span>
              <?php else: ?>
                <span class="badge badge-warning">Đang ẩn</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <a href="<?= e(app_url('admin/product-form.php?id=' . (int) $p['id'])) ?>" class="btn btn-outline btn-sm">Sửa</a>
                <form method="post" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="toggle_product_id" value="<?= (int) $p['id'] ?>">
                  <input type="hidden" name="new_status" value="<?= (int) $p['is_active'] === 1 ? 0 : 1 ?>">
                  <button type="submit" class="btn btn-ghost btn-sm">
                    <?= (int) $p['is_active'] === 1 ? 'Ẩn' : 'Hiện' ?>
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

<?php require __DIR__ . '/includes/footer.php'; ?>
