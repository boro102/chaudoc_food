<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Đặt hàng';
$activeNav = 'cart';
$extraScripts = ['assets/js/checkout.js'];
$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Giỏ hàng', 'url' => url('cart.php')],
    ['label' => 'Đặt hàng'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section style="padding-block: 12px 24px;" data-checkout-page>
    <h1 class="section-title" style="margin-bottom: 6px;">Thông tin đặt hàng</h1>
    <p class="section-subtitle" style="margin-bottom: 16px;">Đặt nhanh không cần đăng nhập — giao tận nơi toàn quốc.</p>

    <div class="empty-state" data-checkout-empty hidden>
      <h2>Giỏ hàng đang trống</h2>
      <p>Vui lòng chọn ít nhất một sản phẩm trước khi tiến hành đặt hàng.</p>
      <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Xem sản phẩm</a>
    </div>

    <div class="two-col-layout" data-checkout-grid>
      <form id="checkout-form" class="panel" data-checkout-form novalidate>
        <h2 class="panel-title">1. Thông tin người nhận</h2>

        <div class="form-grid form-grid-2">
          <div class="form-group">
            <label for="customer_name" class="form-label">Họ và tên <span class="req">*</span></label>
            <input id="customer_name" name="customer_name" type="text" class="form-control" placeholder="Ví dụ: Nguyễn Văn An" autocomplete="name" required>
            <span class="form-error" data-error="customer_name" hidden></span>
          </div>

          <div class="form-group">
            <label for="customer_phone" class="form-label">Số điện thoại <span class="req">*</span></label>
            <input id="customer_phone" name="customer_phone" type="tel" class="form-control" placeholder="Ví dụ: 0912345678" autocomplete="tel" required>
            <span class="form-error" data-error="customer_phone" hidden></span>
          </div>
        </div>

        <div class="form-grid form-grid-3" style="margin-top: 14px;">
          <div class="form-group">
            <label for="province" class="form-label">Tỉnh / Thành phố <span class="req">*</span></label>
            <input id="province" name="province" type="text" class="form-control" placeholder="Ví dụ: An Giang" required>
            <span class="form-error" data-error="province" hidden></span>
          </div>

          <div class="form-group">
            <label for="district" class="form-label">Quận / Huyện <span class="req">*</span></label>
            <input id="district" name="district" type="text" class="form-control" placeholder="Ví dụ: TP. Châu Đốc" required>
            <span class="form-error" data-error="district" hidden></span>
          </div>

          <div class="form-group">
            <label for="ward" class="form-label">Phường / Xã <span class="req">*</span></label>
            <input id="ward" name="ward" type="text" class="form-control" placeholder="Ví dụ: Châu Phú A" required>
            <span class="form-error" data-error="ward" hidden></span>
          </div>
        </div>

        <div class="form-group" style="margin-top: 14px;">
          <label for="address_detail" class="form-label">Địa chỉ chi tiết <span class="req">*</span></label>
          <input id="address_detail" name="address_detail" type="text" class="form-control" placeholder="Số nhà, tên đường, hẻm..." autocomplete="street-address" required>
          <span class="form-error" data-error="address_detail" hidden></span>
        </div>

        <div class="form-group" style="margin-top: 14px;">
          <label for="note" class="form-label">Ghi chú đơn hàng (tùy chọn)</label>
          <textarea id="note" name="note" class="form-control" placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao..."></textarea>
        </div>

        <h2 class="panel-title" style="margin-top: 24px;">2. Phương thức thanh toán</h2>
        <div class="payment-options">
          <label class="payment-option is-selected">
            <input type="radio" name="payment_method" value="cod" checked>
            <div>
              <strong>Thanh toán khi nhận hàng (COD)</strong>
              <small>Kiểm tra gói hàng trước khi thanh toán tiền mặt cho người giao hàng.</small>
            </div>
          </label>

          <label class="payment-option">
            <input type="radio" name="payment_method" value="vietqr">
            <div>
              <strong>Chuyển khoản VietQR</strong>
              <small>Hiển thị mã QR chuyển khoản và nội dung mã đơn sau khi đặt; Admin xác nhận thủ công.</small>
            </div>
          </label>
        </div>
      </form>

      <div class="panel sticky-summary" data-checkout-summary>
        <p class="form-hint">Đang tải tóm tắt đơn hàng...</p>
      </div>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
