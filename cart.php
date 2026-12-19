<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Giỏ hàng';
$activeNav = 'cart';
$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Giỏ hàng'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section style="padding-block: 12px 24px;">
    <h1 class="section-title" style="margin-bottom: 14px;">Giỏ hàng của bạn</h1>
    <div data-cart-page>
      <div class="empty-state">
        <p>Đang tải giỏ hàng...</p>
      </div>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
