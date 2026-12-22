<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/admin_auth.php';
require_once __DIR__ . '/../../includes/repository.php';

require_admin();

$admin = current_admin();
$adminActive = $adminActive ?? 'dashboard';
$adminTitle = isset($adminTitle) && $adminTitle !== '' ? $adminTitle . ' | Admin Đặc Sản Châu Đốc' : 'Admin | Đặc Sản Châu Đốc';
$flash = pull_flash();
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($adminTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/components.css')) ?>">
  <?php $adminCss = __DIR__ . '/../assets/admin.css'; ?>
  <link rel="stylesheet" href="<?= e(app_url('admin/assets/admin.css') . (is_file($adminCss) ? '?v=' . filemtime($adminCss) : '')) ?>">
</head>
<body class="admin-body">
  <header class="admin-topbar">
    <div class="container">
      <div class="admin-topbar-inner">
        <a href="<?= e(app_url('admin/index.php')) ?>" class="admin-brand">
          <span class="mark" aria-hidden="true">CĐ</span>
          <span>Quản trị Đặc Sản Châu Đốc</span>
        </a>

        <nav class="admin-nav" aria-label="Điều hướng quản trị">
          <a href="<?= e(app_url('admin/index.php')) ?>" class="<?= $adminActive === 'dashboard' ? 'is-active' : '' ?>">Tổng quan</a>
          <a href="<?= e(app_url('admin/orders.php')) ?>" class="<?= $adminActive === 'orders' ? 'is-active' : '' ?>">Đơn hàng</a>
          <a href="<?= e(app_url('admin/categories.php')) ?>" class="<?= $adminActive === 'categories' ? 'is-active' : '' ?>">Danh mục</a>
          <a href="<?= e(app_url('admin/products.php')) ?>" class="<?= $adminActive === 'products' ? 'is-active' : '' ?>">Sản phẩm</a>
          <a href="<?= e(app_url('admin/hero-slides.php')) ?>" class="<?= $adminActive === 'hero-slides' ? 'is-active' : '' ?>">Banner</a>
          <a href="<?= e(app_url('admin/settings.php')) ?>" class="<?= $adminActive === 'settings' ? 'is-active' : '' ?>">Cài đặt</a>
          <a href="<?= e(app_url('index.php')) ?>" target="_blank" rel="noopener noreferrer">Xem shop ↗</a>
          <form action="<?= e(app_url('admin/logout.php')) ?>" method="post" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit">Đăng xuất (<?= e($admin['username'] ?? '') ?>)</button>
          </form>
        </nav>
      </div>
    </div>
  </header>

  <main class="container admin-main">
    <?php if ($flash !== null): ?>
      <div class="alert <?= $flash['type'] === 'error' ? 'alert-warning' : 'alert-success' ?>" style="margin-bottom: 16px;">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>
