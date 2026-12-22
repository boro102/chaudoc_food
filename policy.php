<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/rich_content.php';

$cfg = app_config();
$pageTitle = 'Chính sách giao hàng & đổi trả';
$activeNav = 'policy';
$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Chính sách'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section class="section" style="padding-top: 12px;">
    <div class="panel prose">
      <h1 class="section-title">Chính sách giao hàng &amp; đổi trả thực phẩm</h1>

      <?php if (trim((string) ($cfg['policy_content'] ?? '')) !== ''): ?>
        <?= render_rich_content((string) $cfg['policy_content'], $cfg) ?>
      <?php else: ?>
      <h2>1. Phí vận chuyển</h2>
      <ul>
        <li>Phí giao hàng mặc định: <strong><?= e(format_price($cfg['shipping_fee_default'])) ?></strong> / đơn.</li>
        <li><strong>Miễn phí vận chuyển</strong> cho đơn hàng có tạm tính từ <strong><?= e(format_price($cfg['free_shipping_threshold'])) ?></strong> trở lên.</li>
        <li>Đơn hàng được đóng gói hũ kín nắp, túi hút chân không và lót chống sốc kỹ lưỡng khi vận chuyển xa.</li>
      </ul>

      <h2>2. Phương thức thanh toán</h2>
      <ul>
        <li><strong>COD (Thanh toán khi nhận hàng):</strong> Kiểm tra ngoại quan gói hàng trước khi thanh toán.</li>
        <li><strong>Chuyển khoản VietQR:</strong> Sau khi đặt đơn, ghi đúng nội dung mã đơn <code>DSCD-YYMMDD-XXXX</code>. Quản trị viên sẽ kiểm tra và xác nhận thủ công.</li>
      </ul>

      <h2>3. Đổi trả thực phẩm</h2>
      <ul>
        <li>Hỗ trợ đổi mới hoặc hoàn tiền nếu sản phẩm giao sai quy cách, đổ vỡ, hư hỏng trong quá trình vận chuyển hoặc hết hạn sử dụng.</li>
        <li>Vui lòng chụp ảnh / quay video khi mở kiện hàng và liên hệ qua hotline <strong><?= e($cfg['hotline']) ?></strong> hoặc Zalo trong vòng <strong>24 giờ</strong> kể từ khi nhận hàng.</li>
        <li>Không áp dụng đổi trả với thực phẩm đã mở nắp/cắt túi chân không vì lý do cảm quan chủ quan.</li>
      </ul>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
