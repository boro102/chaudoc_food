<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$categorySlug = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$keyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? trim($_GET['sort']) : 'featured';
$allowedSorts = ['featured', 'bestseller', 'price_asc', 'price_desc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'featured';
}

$categories = get_categories();
$currentCategory = $categorySlug !== '' ? find_category_by_slug($categorySlug) : null;
$products = query_products($currentCategory ? $currentCategory['slug'] : null, $keyword, $sort);

$pageHeading = 'Tất cả đặc sản';
if ($keyword !== '') {
    $pageHeading = 'Kết quả tìm kiếm: "' . $keyword . '"';
} elseif ($currentCategory !== null) {
    $pageHeading = $currentCategory['name'];
}

$pageTitle = $pageHeading;
$activeNav = 'products';
$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Sản phẩm', 'url' => $currentCategory ? url('products.php') : null],
];
if ($currentCategory !== null) {
    $breadcrumbs[] = ['label' => $currentCategory['name']];
}

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <div class="catalog-header">
    <h1 class="section-title"><?= e($pageHeading) ?></h1>
    <?php if ($currentCategory !== null && !empty($currentCategory['description'])): ?>
      <p class="section-subtitle"><?= e($currentCategory['description']) ?></p>
    <?php elseif ($keyword !== ''): ?>
      <p class="section-subtitle">Tìm theo tên hoặc mô tả ngắn đặc sản Châu Đốc.</p>
    <?php else: ?>
      <p class="section-subtitle">Đầy đủ các dòng mắm, khô cá lóc đồng, đường thốt nốt và tung lò mò.</p>
    <?php endif; ?>

    <div class="catalog-toolbar">
      <div class="chip-list" aria-label="Lọc theo danh mục">
        <?php
        $allQuery = [];
        if ($keyword !== '') $allQuery['q'] = $keyword;
        if ($sort !== 'featured') $allQuery['sort'] = $sort;
        $allHref = url('products.php' . (!empty($allQuery) ? '?' . http_build_query($allQuery) : ''));
        ?>
        <a href="<?= e($allHref) ?>" class="chip <?= $currentCategory === null ? 'is-active' : '' ?>">Tất cả</a>
        <?php foreach ($categories as $cat): ?>
          <?php
          $catQuery = ['category' => $cat['slug']];
          if ($keyword !== '') $catQuery['q'] = $keyword;
          if ($sort !== 'featured') $catQuery['sort'] = $sort;
          $catHref = url('products.php?' . http_build_query($catQuery));
          ?>
          <a href="<?= e($catHref) ?>" class="chip <?= ($currentCategory['slug'] ?? '') === $cat['slug'] ? 'is-active' : '' ?>">
            <?= e($cat['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="catalog-controls">
        <span class="catalog-count"><?= count($products) ?> sản phẩm</span>
        <form action="<?= e(url('products.php')) ?>" method="get">
          <?php if ($currentCategory !== null): ?>
            <input type="hidden" name="category" value="<?= e($currentCategory['slug']) ?>">
          <?php endif; ?>
          <?php if ($keyword !== ''): ?>
            <input type="hidden" name="q" value="<?= e($keyword) ?>">
          <?php endif; ?>
          <label for="catalog-sort-select" class="sr-only">Sắp xếp sản phẩm</label>
          <select id="catalog-sort-select" name="sort" class="form-control catalog-sort" data-catalog-sort>
            <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Sắp xếp: Nổi bật</option>
            <option value="bestseller" <?= $sort === 'bestseller' ? 'selected' : '' ?>>Bán chạy nhất</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá: Thấp đến cao</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá: Cao đến thấp</option>
          </select>
        </form>
      </div>
    </div>

    <?php if (empty($products)): ?>
      <div class="empty-state">
        <h2>Chưa tìm thấy sản phẩm phù hợp</h2>
        <p>Thử đổi từ khóa hoặc chọn xem tất cả đặc sản Châu Đốc đang có sẵn.</p>
        <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Xem tất cả sản phẩm</a>
      </div>
    <?php else: ?>
      <div class="product-grid" style="margin-bottom: 24px;">
        <?php foreach ($products as $product): ?>
          <?php require __DIR__ . '/includes/components/product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
