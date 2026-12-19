<?php
declare(strict_types=1);

$adminTitle = 'Tổng quan';
$adminActive = 'dashboard';
require __DIR__ . '/includes/header.php';

$pdo = db();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'pending'")->fetchColumn();
$awaitingQr = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_method = 'vietqr' AND payment_status = 'customer_reported_paid'")->fetchColumn();
$totalProducts = (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$activeProducts = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();
$revenuePaid = (int) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status <> 'cancelled' AND payment_status = 'paid'")->fetchColumn();

$recentOrders = $pdo->query(
    'SELECT id, order_code, customer_name, customer_phone, payment_method, payment_status, order_status, total_amount, created_at
     FROM orders
     ORDER BY created_at DESC, id DESC
     LIMIT 8'
)->fetchAll();

$orderLabels = order_status_labels();
$paymentLabels = payment_status_labels();
?>

<div class="admin-page-header">
  <h1 class="admin-page-title">Tổng quan cửa hàng</h1>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="<?= e(app_url('admin/product-form.php')) ?>" class="btn btn-primary btn-sm">+ Thêm sản phẩm</a>
    <a href="<?= e(app_url('admin/orders.php?payment_status=customer_reported_paid')) ?>" class="btn btn-outline btn-sm">Duyệt CK VietQR (<?= $awaitingQr ?>)</a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Đơn chờ xác nhận</div>
    <div class="kpi-value accent"><?= $pendingOrders ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Khách báo đã CK (VietQR)</div>
    <div class="kpi-value accent"><?= $awaitingQr ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Sản phẩm đang bán</div>
    <div class="kpi-value"><?= $activeProducts ?> / <?= $totalProducts ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Doanh thu đã xác nhận</div>
    <div class="kpi-value success"><?= e(format_price($revenuePaid)) ?></div>
  </div>
</div>

<div class="admin-page-header" style="margin-top: 8px;">
  <h2 style="font-size: 1.12rem; font-weight: 700;">Đơn hàng mới nhất</h2>
  <a href="<?= e(app_url('admin/orders.php')) ?>" class="section-link">Xem tất cả →</a>
</div>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Mã đơn</th>
        <th>Khách hàng</th>
        <th>Thanh toán</th>
        <th>Trạng thái đơn</th>
        <th>Tổng tiền</th>
        <th>Ngày đặt</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($recentOrders)): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">Chưa có đơn hàng nào.</td></tr>
      <?php else: ?>
        <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td><strong><?= e($o['order_code']) ?></strong></td>
            <td>
              <div><?= e($o['customer_name']) ?></div>
              <small style="color:var(--text-muted);"><?= e($o['customer_phone']) ?></small>
            </td>
            <td>
              <div><?= $o['payment_method'] === 'vietqr' ? 'VietQR' : 'COD' ?></div>
              <span class="badge <?= $o['payment_status'] === 'paid' ? 'badge-success' : ($o['payment_status'] === 'customer_reported_paid' ? 'badge-warning' : 'badge-danger') ?>">
                <?= e($paymentLabels[$o['payment_status']] ?? $o['payment_status']) ?>
              </span>
            </td>
            <td><span class="badge badge-accent"><?= e($orderLabels[$o['order_status']] ?? $o['order_status']) ?></span></td>
            <td class="tabular-nums"><strong><?= e(format_price((int) $o['total_amount'])) ?></strong></td>
            <td><?= e(date('d/m/Y H:i', strtotime((string) $o['created_at']))) ?></td>
            <td><a href="<?= e(app_url('admin/order-detail.php?id=' . (int) $o['id'])) ?>" class="btn btn-outline btn-sm">Chi tiết</a></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
