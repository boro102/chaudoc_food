<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Xác nhận đơn hàng';
$activeNav = 'cart';
$extraScripts = ['assets/js/order-success.js'];
$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Xác nhận đơn hàng'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section style="padding-block: 8px 28px;" data-order-success>
    <div class="empty-state">
      <p>Đang tải thông tin đơn hàng...</p>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
