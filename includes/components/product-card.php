<?php
declare(strict_types=1);

/**
 * Component tái sử dụng hiển thị thẻ sản phẩm.
 * Biến đầu vào bắt buộc: $product (đã qua hydrate_product()).
 */
$detailUrl = url('product.php?slug=' . urlencode($product['slug']));
$defaultVariant = $product['variants'][0] ?? null;
$imageSrc = asset_url($product['primary_image']);
$altText = $product['images'][0]['alt_text'] ?? $product['name'];
$categoryName = $product['category']['name'] ?? 'Đặc sản';
?>
<article class="product-card">
  <a href="<?= e($detailUrl) ?>" class="product-card-media" aria-label="<?= e($product['name']) ?>">
    <img src="<?= e($imageSrc) ?>" alt="<?= e($altText) ?>" loading="lazy" width="600" height="600">
    <div class="product-card-badges">
      <?php if ((int) $product['is_bestseller'] === 1): ?>
        <span class="badge badge-primary">Bán chạy</span>
      <?php endif; ?>
      <?php if ($product['has_discount']): ?>
        <span class="badge badge-gold">Tiết kiệm</span>
      <?php endif; ?>
    </div>
  </a>

  <div class="product-card-body">
    <div class="product-card-cat"><?= e($categoryName) ?></div>
    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>"><?= e($product['name']) ?></a>
    </h3>
    <div class="product-card-variants">Quy cách: <?= e($product['variant_summary']) ?></div>

    <div class="product-card-price-row">
      <span class="price-current">Từ <?= e(format_price($product['min_price'])) ?></span>
      <?php if ($product['compare_at_min'] !== null): ?>
        <span class="price-compare"><?= e(format_price($product['compare_at_min'])) ?></span>
      <?php endif; ?>
    </div>

    <div class="product-card-actions">
      <?php if ($defaultVariant !== null && (int) $defaultVariant['stock_qty'] > 0): ?>
        <button type="button"
                class="btn btn-outline btn-sm btn-block"
                data-quick-add
                data-product-id="<?= e((int) $product['id']) ?>"
                data-product-slug="<?= e($product['slug']) ?>"
                data-product-name="<?= e($product['name']) ?>"
                data-image-url="<?= e($imageSrc) ?>"
                data-variant-id="<?= e((int) $defaultVariant['id']) ?>"
                data-variant-label="<?= e($defaultVariant['label']) ?>"
                data-sku="<?= e($defaultVariant['sku']) ?>"
                data-price="<?= e((int) $defaultVariant['price']) ?>"
                data-stock="<?= e((int) $defaultVariant['stock_qty']) ?>">
          Thêm <?= e($defaultVariant['label']) ?>
        </button>
      <?php else: ?>
        <a href="<?= e($detailUrl) ?>" class="btn btn-outline btn-sm btn-block">Xem chi tiết</a>
      <?php endif; ?>
    </div>
  </div>
</article>
