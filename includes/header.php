<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$cfg = app_config();
$categoriesNav = get_categories();
$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | ' . $cfg['store_name'] : $cfg['store_name'] . ' — ' . $cfg['store_tagline'];
$pageDescription = $pageDescription ?? 'Đặc sản chính gốc Châu Đốc — An Giang: Mắm cá linh, cá sặc, mắm thái, khô cá lóc đồng, đường thốt nốt, tung lò mò. Đóng gói hút chân không, giao hàng toàn quốc.';
$activeNav = $activeNav ?? '';
$bodyClass = $bodyClass ?? '';
$searchKeyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$extraScripts = $extraScripts ?? [];

$appJsConfig = [
    'baseUrl' => url(''),
    'shippingFeeDefault' => (int) $cfg['shipping_fee_default'],
    'freeShippingThreshold' => (int) $cfg['free_shipping_threshold'],
    'storeName' => $cfg['store_name'],
    'hotline' => $cfg['hotline'],
    'zaloPhone' => $cfg['zalo_phone'],
    'bankName' => $cfg['vietqr_bank_name'],
    'bankBin' => $cfg['vietqr_bank_bin'],
    'accountNo' => $cfg['vietqr_account_no'],
    'accountName' => $cfg['vietqr_account_name'],
];
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/pages.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>"
      data-base-url="<?= e(url('')) ?>"
      data-shipping-fee="<?= e((int) $cfg['shipping_fee_default']) ?>"
      data-freeship-threshold="<?= e((int) $cfg['free_shipping_threshold']) ?>"
      data-zalo-phone="<?= e($cfg['zalo_phone']) ?>"
      data-bank-name="<?= e($cfg['vietqr_bank_name']) ?>"
      data-account-no="<?= e($cfg['vietqr_account_no']) ?>"
      data-account-name="<?= e($cfg['vietqr_account_name']) ?>">

  <div class="announcement-bar">
    <?php if (!empty($cfg['announcement_text'])): ?>
      <?= e($cfg['announcement_text']) ?>
    <?php else: ?>
      Đặc sản chính gốc Châu Đốc — <strong>Miễn phí giao hàng</strong> cho đơn từ <strong><?= e(format_price($cfg['free_shipping_threshold'])) ?></strong>
    <?php endif; ?>
  </div>

  <header class="site-header">
    <div class="container">
      <div class="header-inner">
        <div class="header-left">
          <button type="button" class="icon-btn mobile-menu-trigger" data-drawer-open="mobile-menu-drawer" aria-label="Mở menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>

          <a href="<?= e(url('index.php')) ?>" class="brand-logo" aria-label="Trang chủ <?= e($cfg['store_name']) ?>">
            <span class="brand-mark" aria-hidden="true">CĐ</span>
            <span class="brand-text">
              <strong>Đặc Sản Châu Đốc</strong>
              <small>An Giang • Chính gốc</small>
            </span>
          </a>
        </div>

        <nav class="header-nav" aria-label="Điều hướng chính">
          <a href="<?= e(url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'is-active' : '' ?>">Trang chủ</a>
          <a href="<?= e(url('products.php')) ?>" class="<?= $activeNav === 'products' ? 'is-active' : '' ?>">Sản phẩm</a>
          <a href="<?= e(url('about.php')) ?>" class="<?= $activeNav === 'about' ? 'is-active' : '' ?>">Giới thiệu</a>
          <a href="<?= e(url('policy.php')) ?>" class="<?= $activeNav === 'policy' ? 'is-active' : '' ?>">Chính sách</a>
          <a href="<?= e(url('contact.php')) ?>" class="<?= $activeNav === 'contact' ? 'is-active' : '' ?>">Liên hệ</a>
        </nav>

        <form action="<?= e(url('products.php')) ?>" method="get" class="header-search" role="search">
          <label for="header-search-input" class="sr-only">Tìm đặc sản Châu Đốc</label>
          <input id="header-search-input" type="search" name="q" value="<?= e($searchKeyword) ?>" placeholder="Tìm mắm, khô cá lóc, đường thốt nốt...">
          <button type="submit" aria-label="Tìm kiếm">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
              <circle cx="11" cy="11" r="7"></circle>
              <line x1="20" y1="20" x2="16.2" y2="16.2"></line>
            </svg>
          </button>
        </form>

        <div class="header-actions">
          <button type="button" class="icon-btn" data-drawer-open="mini-cart-drawer" aria-label="Mở giỏ hàng">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M6 6h15l-1.5 9h-12z"></path>
              <circle cx="9" cy="20" r="1.5"></circle>
              <circle cx="18" cy="20" r="1.5"></circle>
              <path d="M6 6L5 3H2"></path>
            </svg>
            <span class="cart-badge is-empty" data-cart-badge>0</span>
          </button>
        </div>
      </div>

      <div class="mobile-search-bar">
        <form action="<?= e(url('products.php')) ?>" method="get" class="mobile-search-form" role="search">
          <label for="mobile-search-input" class="sr-only">Tìm đặc sản</label>
          <input id="mobile-search-input" type="search" name="q" value="<?= e($searchKeyword) ?>" placeholder="Tìm mắm cá linh, khô cá lóc, tung lò mò...">
          <button type="submit" aria-label="Tìm kiếm">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
              <circle cx="11" cy="11" r="7"></circle>
              <line x1="20" y1="20" x2="16.2" y2="16.2"></line>
            </svg>
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="main-content">
