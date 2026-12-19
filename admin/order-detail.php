<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/repository.php';
require_admin();

$pdo = db();
$id = (int) ($_GET['id'] ?? $_POST['order_id'] ?? 0);
$orderLabels = order_status_labels();
$paymentLabels = payment_status_labels();

if ($id <= 0) {
    header('Location: ' . app_url('admin/orders.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $newOrderStatus = (string) ($_POST['order_status'] ?? 'pending');
    $newPaymentStatus = (string) ($_POST['payment_status'] ?? 'unpaid');
    $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

    if (!isset($orderLabels[$newOrderStatus]) || !isset($paymentLabels[$newPaymentStatus])) {
        set_flash('error', 'Trạng thái cập nhật không hợp lệ.');
    } else {
        $paidAtSql = $newPaymentStatus === 'paid' ? 'COALESCE(paid_at, NOW())' : ($newPaymentStatus === 'unpaid' ? 'NULL' : 'paid_at');
        $stmt = $pdo->prepare(
            "UPDATE orders
             SET order_status = :os,
                 payment_status = :ps,
                 admin_note = :note,
                 paid_at = {$paidAtSql}
             WHERE id = :id"
        );
        $stmt->execute([
            'os'   => $newOrderStatus,
            'ps'   => $newPaymentStatus,
            'note' => $adminNote !== '' ? $adminNote : null,
            'id'   => $id,
        ]);
        set_flash('success', 'Đã cập nhật trạng thái đơn hàng và thanh toán.');
    }

    header('Location: ' . app_url('admin/order-detail.php?id=' . $id));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Không tìm thấy đơn hàng.');
    header('Location: ' . app_url('admin/orders.php'));
    exit;
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC');
$itemsStmt->execute(['oid' => $id]);
$items = $itemsStmt->fetchAll();

$adminTitle = 'Đơn hàng ' . $order['order_code'];
$adminActive = 'orders';
require __DIR__ . '/includes/header.php';
?>

<div class="admin-page-header">
  <div>
    <h1 class="admin-page-title">Đơn hàng <?= e($order['order_code']) ?></h1>
    <p class="section-subtitle">Đặt lúc <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
  </div>
  <a href="<?= e(app_url('admin/orders.php')) ?>" class="btn btn-outline btn-sm">← Danh sách đơn</a>
</div>

<div class="two-col-layout" style="margin-top: 0;">
  <div style="display:flex;flex-direction:column;gap:18px;">
    <div class="panel">
      <h2 class="panel-title">Sản phẩm trong đơn</h2>
      <div class="table-wrap" style="border:0;">
        <table class="admin-table" style="min-width: 480px;">
          <thead>
            <tr>
              <th>Sản phẩm</th>
              <th>SKU</th>
              <th>Đơn giá</th>
              <th>SL</th>
              <th>Thành tiền</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item): ?>
              <tr>
                <td>
                  <strong><?= e($item['product_name']) ?></strong>
                  <div><small style="color:var(--text-muted);"><?= e($item['variant_label']) ?></small></div>
                </td>
                <td><?= e($item['sku'] ?? '—') ?></td>
                <td class="tabular-nums"><?= e(format_price((int) $item['unit_price'])) ?></td>
                <td class="tabular-nums"><?= (int) $item['quantity'] ?></td>
                <td class="tabular-nums"><strong><?= e(format_price((int) $item['line_total'])) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="margin-top: 12px;">
        <div class="summary-row"><span>Tạm tính</span><strong class="tabular-nums"><?= e(format_price((int) $order['subtotal'])) ?></strong></div>
        <div class="summary-row"><span>Phí giao hàng</span><strong class="tabular-nums"><?= (int) $order['shipping_fee'] === 0 ? 'Miễn phí' : e(format_price((int) $order['shipping_fee'])) ?></strong></div>
        <div class="summary-row total"><span>Tổng cộng</span><span class="tabular-nums"><?= e(format_price((int) $order['total_amount'])) ?></span></div>
      </div>
    </div>

    <div class="panel">
      <h2 class="panel-title">Thông tin người nhận</h2>
      <dl class="pd-info-table" style="margin-top:0;border-top:0;">
        <div class="pd-info-row"><dt>Họ tên</dt><dd><?= e($order['customer_name']) ?></dd></div>
        <div class="pd-info-row"><dt>Số điện thoại</dt><dd><a href="tel:<?= e($order['customer_phone']) ?>" style="color:var(--brand-primary);font-weight:700;"><?= e($order['customer_phone']) ?></a></dd></div>
        <div class="pd-info-row"><dt>Địa chỉ</dt><dd><?= e($order['address_detail'] . ', ' . $order['ward'] . ', ' . $order['district'] . ', ' . $order['province']) ?></dd></div>
        <div class="pd-info-row"><dt>Ghi chú khách</dt><dd><?= e($order['note'] ?: '—') ?></dd></div>
        <div class="pd-info-row"><dt>Phương thức</dt><dd><?= $order['payment_method'] === 'vietqr' ? 'Chuyển khoản VietQR' : 'COD (nhận hàng trả tiền)' ?></dd></div>
        <?php if ($order['payment_method'] === 'vietqr'): ?>
          <div class="pd-info-row"><dt>Nội dung CK</dt><dd><strong><?= e($order['transfer_content'] ?: $order['order_code']) ?></strong></dd></div>
        <?php endif; ?>
        <?php if (!empty($order['customer_reported_paid_at'])): ?>
          <div class="pd-info-row"><dt>Khách báo CK</dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $order['customer_reported_paid_at']))) ?></dd></div>
        <?php endif; ?>
        <?php if (!empty($order['paid_at'])): ?>
          <div class="pd-info-row"><dt>Xác nhận nhận tiền</dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $order['paid_at']))) ?></dd></div>
        <?php endif; ?>
      </dl>
    </div>
  </div>

  <div class="panel sticky-summary">
    <h2 class="panel-title">Cập nhật xử lý đơn</h2>
    <form method="post" style="display:flex;flex-direction:column;gap:14px;">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

      <div class="form-group">
        <label for="order_status" class="form-label">Trạng thái đơn hàng</label>
        <select id="order_status" name="order_status" class="form-control">
          <?php foreach ($orderLabels as $val => $lbl): ?>
            <option value="<?= e($val) ?>" <?= $order['order_status'] === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="payment_status" class="form-label">Trạng thái thanh toán</label>
        <select id="payment_status" name="payment_status" class="form-control">
          <?php foreach ($paymentLabels as $val => $lbl): ?>
            <option value="<?= e($val) ?>" <?= $order['payment_status'] === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($order['payment_method'] === 'vietqr' && $order['payment_status'] === 'customer_reported_paid'): ?>
          <span class="form-hint" style="color:var(--warning);font-weight:600;">Khách đã bấm "Tôi đã chuyển khoản" — kiểm tra sao kê rồi chuyển sang "Đã nhận tiền".</span>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="admin_note" class="form-label">Ghi chú nội bộ</label>
        <textarea id="admin_note" name="admin_note" class="form-control" rows="3" placeholder="Ví dụ: Đã gọi xác nhận, giao GHTK mã..."><?= e($order['admin_note'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Lưu cập nhật</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
