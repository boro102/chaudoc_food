<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/rich_content.php';

$cfg = app_config();
$pageTitle = 'Giới thiệu';
$activeNav = 'about';
$breadcrumbs = [
    ['label' => 'Trang chủ', 'url' => url('index.php')],
    ['label' => 'Giới thiệu'],
];

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php require __DIR__ . '/includes/components/breadcrumb.php'; ?>

  <section class="section" style="padding-top: 12px;">
    <div class="panel prose">
      <h1 class="section-title">Câu chuyện <?= e($cfg['store_name']) ?></h1>
      <?php if (trim((string) ($cfg['about_content'] ?? '')) !== ''): ?>
        <?= render_rich_content((string) $cfg['about_content'], $cfg) ?>
      <?php else: ?>
      <p>
        Nhắc đến Châu Đốc (An Giang) là nhắc đến thủ phủ của những hũ mắm cá linh, mắm cá sặc, mắm thái thơm nồng, những mẻ khô cá lóc đồng phơi nắng tự nhiên, đường thốt nốt ngọt dịu vùng Bảy Núi và tung lò mò béo thơm.
      </p>
      <p>
        <strong><?= e($cfg['store_name']) ?></strong> ra đời với mong muốn đưa những món đặc sản đúng vị quê nhà đến bàn ăn của gia đình bạn trên khắp cả nước — chọn lọc nguyên liệu tươi ngon, quy trình đóng gói sạch sẽ và giá bán minh bạch theo từng quy cách đóng gói.
      </p>

      <h2>Cam kết của chúng tôi</h2>
      <ul>
        <li><strong>Nguồn gốc rõ ràng:</strong> 100% sản phẩm tuyển chọn từ Châu Đốc — An Giang.</li>
        <li><strong>Đóng gói cẩn thận:</strong> Hũ mắm đậy kín nắp, khô và lạp xưởng hút chân không kỹ lưỡng trước khi gửi đi.</li>
        <li><strong>Minh bạch giá &amp; quy cách:</strong> Dễ chọn quy cách đóng gói phù hợp tùy nhu cầu dùng trong gia đình hay biếu tặng.</li>
      </ul>
      <?php endif; ?>

      <div style="margin-top: 8px;">
        <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Khám phá sản phẩm</a>
      </div>
    </div>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
