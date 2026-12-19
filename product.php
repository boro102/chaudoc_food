<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? trim($_GET['slug']) : '';
$product = $slug !== '' ? find_product_by_slug($slug) : null;

if ($product === null) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy sản phẩm';
    $activeNav = 'products';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container section">
      <div class="empty-state">
        <h1>Không tìm thấy sản phẩm</h1>
        <p>Sản phẩm bạn tìm có thể đã đổi đường dẫn hoặc tạm ngưng bán.</p>
        <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Quay lại danh mục sản phẩm</a>
      </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $product['name'];
$pageDescription = $product['short_description'] ?? $product['name'];
$activeNav = 'products';
$bodyClass = 'has-sticky-action';
$extraScripts = ['assets/js/product-detail.js'];

$defaultVariant = $product['variants'][0] ?? null;
$primaryImageUrl = asset_url($product['primary_image']);
$category = $product['category'];

$related = array_values(array_filter(
    get_products(),
    static fn(array $p): bool => (int) $p['id'] !== (int) $product['id'] && (int) $p['category_id'] === (int) $product['category_id']
));
if (count($related) < 4) {
    $others = array_values(array_filter(
        get_products(),
        static fn(array $p): bool => (int) $p['id'] !== (int) $product['id'] && (int) $p['category_id'] !== (int) $product['category_id']
    ));
    $related = array_slice(array_merge($related, $others), 0, 4);
}

$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Sản phẩm', 'url' => url('products.php')],
];
if ($category !== null) {
    $breadcrumbs[] = ['label' => $category['name'], 'url' => url('products.php?category=' . urlencode($category['slug']))];
}
$breadcrumbs[] = ['label' => $product['name']];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section class="product-detail-grid"
           data-product-detail
           data-product-id="<?= e((int) $product['id']) ?>"
           data-product-slug="<?= e($product['slug']) ?>"
           data-product-name="<?= e($product['name']) ?>"
           data-primary-image="<?= e($primaryImageUrl) ?>">
    <!-- Gallery -->
    <div>
      <div class="gallery-main">
        <img src="<?= e($primaryImageUrl) ?>"
             alt="<?= e($product['images'][0]['alt_text'] ?? $product['name']) ?>"
             width="600" height="600"
             data-gallery-main>
      </div>

      <?php if (count($product['images']) > 1): ?>
        <div class="gallery-thumbs" aria-label="Ảnh sản phẩm">
          <?php foreach ($product['images'] as $idx => $img): ?>
            <button type="button"
                    class="gallery-thumb <?= $idx === 0 ? 'is-active' : '' ?>"
                    data-gallery-thumb
                    data-image-src="<?= e(asset_url($img['image_url'])) ?>"
                    data-image-alt="<?= e($img['alt_text'] ?? $product['name']) ?>"
                    aria-label="Xem ảnh <?= $idx + 1 ?>">
              <img src="<?= e(asset_url($img['image_url'])) ?>" alt="<?= e($img['alt_text'] ?? $product['name']) ?>" width="72" height="72">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Info & Variant Picker -->
    <div>
      <div style="display:flex;flex-wrap:wrap;gap:6px;">
        <?php if ($category !== null): ?>
          <a href="<?= e(url('products.php?category=' . urlencode($category['slug']))) ?>" class="badge badge-accent"><?= e($category['name']) ?></a>
        <?php endif; ?>
        <?php if ((int) $product['is_bestseller'] === 1): ?>
          <span class="badge badge-primary">Bán chạy</span>
        <?php endif; ?>
      </div>

      <h1 class="pd-title"><?= e($product['name']) ?></h1>
      <p class="pd-short"><?= e($product['short_description']) ?></p>

      <div class="pd-price-box">
        <span class="pd-price-current" data-pd-price>
          <?= $defaultVariant ? e(format_price($defaultVariant['price'])) : e(format_price($product['min_price'])) ?>
        </span>
        <?php $hasCmp = $defaultVariant && !empty($defaultVariant['compare_at_price']) && (int) $defaultVariant['compare_at_price'] > (int) $defaultVariant['price']; ?>
        <span class="pd-price-compare" data-pd-compare <?= $hasCmp ? '' : 'hidden' ?>>
          <?= $hasCmp ? e(format_price($defaultVariant['compare_at_price'])) : '' ?>
        </span>
      </div>

      <?php if (!empty($product['variants'])): ?>
        <div class="pd-meta-block">
          <span class="pd-field-label">Chọn trọng lượng / quy cách</span>
          <div class="variant-list" role="group" aria-label="Chọn biến thể">
            <?php foreach ($product['variants'] as $idx => $variant): ?>
              <button type="button"
                      class="variant-btn <?= $idx === 0 ? 'is-active' : '' ?>"
                      data-variant-btn
                      data-variant-id="<?= e((int) $variant['id']) ?>"
                      data-label="<?= e($variant['label']) ?>"
                      data-sku="<?= e($variant['sku']) ?>"
                      data-price="<?= e((int) $variant['price']) ?>"
                      data-compare-price="<?= e($variant['compare_at_price'] ?? '') ?>"
                      data-stock="<?= e((int) $variant['stock_qty']) ?>"
                      <?= (int) $variant['stock_qty'] <= 0 ? 'disabled' : '' ?>>
                <strong><?= e($variant['label']) ?></strong>
                <span><?= e(format_price($variant['price'])) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
          <div class="pd-stock-line" data-pd-stock></div>
        </div>
      <?php endif; ?>

      <div class="pd-meta-block">
        <span class="pd-field-label">Số lượng</span>
        <div class="qty-stepper">
          <button type="button" class="qty-btn" data-pd-dec aria-label="Giảm số lượng">−</button>
          <input type="text" class="qty-input" value="1" readonly data-pd-qty aria-label="Số lượng mua">
          <button type="button" class="qty-btn" data-pd-inc aria-label="Tăng số lượng">+</button>
        </div>
      </div>

      <div class="pd-actions-desktop">
        <button type="button" class="btn btn-outline" data-pd-add>Thêm vào giỏ</button>
        <button type="button" class="btn btn-primary" data-pd-buy-now>Mua ngay</button>
      </div>

      <dl class="pd-info-table">
        <div class="pd-info-row">
          <dt>Mã SKU</dt>
          <dd data-pd-sku><?= e($defaultVariant['sku'] ?? '—') ?></dd>
        </div>
        <div class="pd-info-row">
          <dt>Xuất xứ</dt>
          <dd><?= e($product['origin']) ?></dd>
        </div>
        <div class="pd-info-row">
          <dt>Hạn sử dụng</dt>
          <dd><?= e($product['shelf_life']) ?></dd>
        </div>
        <div class="pd-info-row">
          <dt>Bảo quản</dt>
          <dd><?= e($product['storage_instructions']) ?></dd>
        </div>
      </dl>

      <div class="panel" style="margin-top: 18px; padding: 16px;">
        <h2 style="font-size: 1rem; font-weight: 700; margin-bottom: 6px;">Mô tả chi tiết</h2>
        <p style="font-size: 0.94rem; color: var(--text-secondary); line-height: 1.65;">
          <?= e($product['description']) ?>
        </p>
      </div>
    </div>
  </section>

  <?php if (!empty($related)): ?>
    <section class="section">
      <div class="section-header">
        <h2 class="section-title">Đặc sản gợi ý</h2>
        <a href="<?= e(url('products.php')) ?>" class="section-link">Xem tất cả →</a>
      </div>
      <div class="product-grid">
        <?php foreach ($related as $product): ?>
          <?php require __DIR__ . '/includes/components/product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<!-- Sticky Mobile Action Bar -->
<div class="sticky-buy-bar" aria-label="Hành động mua hàng nhanh">
  <button type="button" class="btn btn-outline" data-pd-add>Thêm vào giỏ</button>
  <button type="button" class="btn btn-primary" data-pd-buy-now>Mua ngay</button>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
