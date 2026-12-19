<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$cfg = app_config();
$pageTitle = 'Trang chủ';
$activeNav = 'home';

$heroSlides = get_hero_slides();
$extraScripts = ['assets/js/hero-slider.js'];
$categories = get_categories();
$allProducts = get_products();
$bestsellers = array_values(array_filter($allProducts, static fn(array $p): bool => (int) $p['is_bestseller'] === 1 || (int) $p['is_featured'] === 1));
// Nút CTA danh mục: ưu tiên mắm Châu Đốc nếu danh mục còn tồn tại,
// không thì lấy danh mục đầu tiên đang có, tránh dẫn tới trang rỗng.
$heroCtaCategory = null;
foreach ($categories as $cat) {
    if (($cat['slug'] ?? '') === 'mam-chau-doc') {
        $heroCtaCategory = $cat;
        break;
    }
}
$heroCtaCategory ??= $categories[0] ?? null;

require __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <div class="container">
    <div class="hero-frame">
      <?php if (count($heroSlides) >= 2): ?>
        <div class="hero-slider" data-hero-slider tabindex="0" role="region" aria-roledescription="carousel" aria-label="Banner <?= e($cfg['store_name']) ?>">
          <div class="hero-track" data-hero-track>
            <?php foreach ($heroSlides as $i => $slide): ?>
              <figure class="hero-slide" data-hero-slide aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
                <img src="<?= e($slide['url']) ?>"
                     alt="<?= e($slide['alt_text']) ?>"
                     width="1200" height="520"
                     <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
              </figure>
            <?php endforeach; ?>
          </div>
          <button type="button" class="hero-nav hero-nav-prev" data-hero-prev aria-label="Ảnh banner trước">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
          </button>
          <button type="button" class="hero-nav hero-nav-next" data-hero-next aria-label="Ảnh banner tiếp theo">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
          </button>
          <div class="hero-dots">
            <?php foreach ($heroSlides as $i => $slide): ?>
              <button type="button" class="hero-dot<?= $i === 0 ? ' is-active' : '' ?>" data-hero-dot
                      aria-label="Xem ảnh banner <?= e($i + 1) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php else: ?>
        <img src="<?= e($heroSlides[0]['url'] ?? hero_image_url()) ?>"
             alt="<?= e($heroSlides[0]['alt_text'] ?? ($cfg['store_name'] . ' — ' . $cfg['store_tagline'])) ?>"
             width="1200" height="520" fetchpriority="high">
      <?php endif; ?>
    </div>
    <div class="hero-cta-row">
      <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Mua sắm ngay</a>
      <?php if ($heroCtaCategory !== null): ?>
        <a href="<?= e(url('products.php?category=' . urlencode($heroCtaCategory['slug']))) ?>" class="btn btn-outline">Xem <?= e($heroCtaCategory['name']) ?></a>
      <?php endif; ?>
      <a href="<?= e(url('about.php')) ?>" class="btn btn-ghost">Câu chuyện thương hiệu</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Danh mục nổi bật</h1>
        <p class="section-subtitle">Chọn nhanh đặc sản theo nhóm món quen thuộc</p>
      </div>
      <a href="<?= e(url('products.php')) ?>" class="section-link">Xem tất cả →</a>
    </div>

    <div class="category-grid">
      <?php foreach ($categories as $category): ?>
        <?php $itemCount = count_products_by_category((int) $category['id']); ?>
        <a href="<?= e(url('products.php?category=' . urlencode($category['slug']))) ?>" class="category-card">
          <div class="category-card-media">
            <img src="<?= e(asset_url($category['image_url'])) ?>" alt="<?= e($category['name']) ?>" width="480" height="360" loading="lazy">
          </div>
          <div class="category-card-body">
            <div class="category-card-title"><?= e($category['name']) ?></div>
            <div class="category-card-meta">
              <?= $itemCount > 0 ? e($itemCount . ' sản phẩm') : 'Đang cập nhật' ?>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top: 8px;">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">Đặc sản bán chạy &amp; nổi bật</h2>
        <p class="section-subtitle"><?= e(count($bestsellers)) ?> món đặc sản được khách tin chọn — nhiều quy cách đóng gói tiện lợi</p>
      </div>
      <a href="<?= e(url('products.php?sort=bestseller')) ?>" class="section-link">Xem thêm →</a>
    </div>

    <div class="product-grid">
      <?php foreach ($bestsellers as $product): ?>
        <?php require __DIR__ . '/includes/components/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top: 8px;">
  <div class="container">
    <div class="trust-grid">
      <div class="trust-card">
        <div class="trust-icon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
            <circle cx="12" cy="10" r="3"></circle>
          </svg>
        </div>
        <div>
          <h3>Nguồn gốc Châu Đốc</h3>
          <p>Tuyển chọn trực tiếp từ các lò mắm và cơ sở uy tín tại Châu Đốc — An Giang.</p>
        </div>
      </div>

      <div class="trust-card">
        <div class="trust-icon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
            <line x1="12" y1="22.08" x2="12" y2="12"></line>
          </svg>
        </div>
        <div>
          <h3>Đóng gói hút chân không</h3>
          <p>Hũ kín nắp, túi hút chân không sạch sẽ, hạn chế mùi khi vận chuyển đi xa.</p>
        </div>
      </div>

      <div class="trust-card">
        <div class="trust-icon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
            <rect x="1" y="3" width="15" height="13"></rect>
            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
            <circle cx="5.5" cy="18.5" r="2.5"></circle>
            <circle cx="18.5" cy="18.5" r="2.5"></circle>
          </svg>
        </div>
        <div>
          <h3>Freeship đơn từ <?= e(format_price($cfg['free_shipping_threshold'])) ?></h3>
          <p>Phí giao hàng mặc định <?= e(format_price($cfg['shipping_fee_default'])) ?>. Hỗ trợ thanh toán COD và chuyển khoản VietQR.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
