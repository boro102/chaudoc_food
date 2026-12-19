<?php
declare(strict_types=1);

$adminTitle = 'Quản lý đơn hàng';
$adminActive = 'orders';
require __DIR__ . '/includes/header.php';

$pdo = db();
$orderLabels = order_status_labels();
$paymentLabels = payment_status_labels();

$q = trim((string) ($_GET['q'] ?? ''));
$orderStatus = trim((string) ($_GET['order_status'] ?? ''));
$paymentStatus = trim((string) ($_GET['payment_status'] ?? ''));

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(order_code LIKE :q1 OR customer_name LIKE :q2 OR customer_phone LIKE :q3)';
    $like = '%' . $q . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}
if (isset($orderLabels[$orderStatus])) {
    $where[] = 'order_status = :os';
    $params['os'] = $orderStatus;
}
if (isset($paymentLabels[$paymentStatus])) {
    $where[] = 'payment_status = :ps';
    $params['ps'] = $paymentStatus;
}

$sql = 'SELECT * FROM orders';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC, id DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>

<div class="admin-page-header">
  <h1 class="admin-page-title">Đơn hàng (<?= count($orders) ?>)</h1>
</div>

<form method="get" class="admin-filters">
  <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Tìm mã đơn, tên hoặc SĐT...">
  <select name="order_status" class="form-control">
    <option value="">Mọi trạng thái đơn</option>
    <?php foreach ($orderLabels as $val => $lbl): ?>
      <option value="<?= e($val) ?>" <?= $orderStatus === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="payment_status" class="form-control">
    <option value="">Mọi trạng thái thanh toán</option>
    <?php foreach ($paymentLabels as $val => $lbl): ?>
      <option value="<?= e($val) ?>" <?= $paymentStatus === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-outline btn-sm">Lọc</button>
</form>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Mã đơn</th>
        <th>Người nhận</th>
        <th>Phương thức</th>
        <th>Thanh toán</th>
        <th>Trạng thái đơn</th>
        <th>Tổng tiền</th>
        <th>Ngày đặt</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($orders)): ?>
        <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:24px;">Không có đơn hàng phù hợp.</td></tr>
      <?php else: ?>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong><?= e($o['order_code']) ?></strong></td>
            <td>
              <div><?= e($o['customer_name']) ?></div>
              <small style="color:var(--text-muted);"><?= e($o['customer_phone']) ?></small>
            </td>
            <td><?= $o['payment_method'] === 'vietqr' ? 'VietQR' : 'COD' ?></td>
            <td>
              <span class="badge <?= $o['payment_status'] === 'paid' ? 'badge-success' : ($o['payment_status'] === 'customer_reported_paid' ? 'badge-warning' : 'badge-danger') ?>">
                <?= e($paymentLabels[$o['payment_status']] ?? $o['payment_status']) ?>
              </span>
            </td>
            <td>
              <span class="badge badge-accent"><?= e($orderLabels[$o['order_status']] ?? $o['order_status']) ?></span>
            </td>
            <td class="tabular-nums"><strong><?= e(format_price((int) $o['total_amount'])) ?></strong></td>
            <td><?= e(date('d/m/Y H:i', strtotime((string) $o['created_at']))) ?></td>
            <td>
              <a href="<?= e(app_url('admin/order-detail.php?id=' . (int) $o['id'])) ?>" class="btn btn-outline btn-sm">Xử lý</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
