<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$cfg = app_config();
$pageTitle = 'Liên hệ';
$activeNav = 'contact';
$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Liên hệ'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section class="section" style="padding-top: 12px;">
    <h1 class="section-title">Liên hệ <?= e($cfg['store_name']) ?></h1>
    <p class="section-subtitle">Hỗ trợ tư vấn chọn món, đặt quà biếu hoặc kiểm tra tình trạng đơn hàng.</p>

    <div class="contact-grid">
      <div class="info-card">
        <h3>Thông tin cửa hàng</h3>
        <dl class="pd-info-table" style="margin-top: 8px; border-top: 0;">
          <div class="pd-info-row"><dt>Địa chỉ</dt><dd><?= e($cfg['store_address']) ?></dd></div>
          <div class="pd-info-row"><dt>Hotline</dt><dd><a href="tel:<?= e($cfg['hotline_tel']) ?>" style="color:var(--brand-primary);font-weight:700;"><?= e($cfg['hotline']) ?></a></dd></div>
          <div class="pd-info-row"><dt>Zalo</dt><dd><a href="<?= e(zalo_link('Chào ' . $cfg['store_name'] . ', mình cần tư vấn.')) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--zalo);font-weight:700;"><?= e($cfg['hotline']) ?></a></dd></div>
          <div class="pd-info-row"><dt>Email</dt><dd><?= e($cfg['email']) ?></dd></div>
          <div class="pd-info-row"><dt>Giờ mở cửa</dt><dd><?= e($cfg['opening_hours']) ?></dd></div>
        </dl>
      </div>

      <div class="info-card">
        <h3>Cần tư vấn nhanh?</h3>
        <p style="font-size: 0.94rem; color: var(--text-secondary); margin-bottom: 16px;">
          Nhắn trực tiếp qua Zalo hoặc gọi hotline để được tư vấn quy cách đóng gói của từng sản phẩm, chọn combo quà biếu hoặc kiểm tra phí vận chuyển.
        </p>
        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
          <a href="<?= e(zalo_link('Chào ' . $cfg['store_name'] . ', mình muốn đặt hàng đặc sản.')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-zalo">Chat Zalo ngay</a>
          <a href="tel:<?= e($cfg['hotline_tel']) ?>" class="btn btn-primary">Gọi <?= e($cfg['hotline']) ?></a>
        </div>
      </div>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
