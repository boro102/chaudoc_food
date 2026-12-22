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

$orderCode = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';
$dbAvailable = is_db_available();
$serverOrder = ($orderCode !== '' && $dbAvailable) ? db_find_order_by_code($orderCode) : null;
$serverOrderJson = $serverOrder ? json_encode($serverOrder, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) : '';

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section style="padding-block: 8px 28px;"
           data-order-success
           data-from-db="<?= $serverOrder ? '1' : '0' ?>"
           data-db-available="<?= $dbAvailable ? '1' : '0' ?>"
           data-server-order="<?= e($serverOrderJson) ?>">
    <div class="empty-state">
      <p>Đang tải thông tin đơn hàng...</p>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
