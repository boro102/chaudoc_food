<?php
declare(strict_types=1);

/**
 * Breadcrumb đơn giản.
 * $breadcrumbs = [ ['label' => 'Trang chủ', 'url' => url('index.php')], ['label' => 'Sản phẩm'] ]
 */
$breadcrumbs = $breadcrumbs ?? [];
if (empty($breadcrumbs)) {
    return;
}
?>
<nav class="breadcrumb" aria-label="Đường dẫn trang">
  <ol>
    <?php foreach ($breadcrumbs as $idx => $crumb): ?>
      <?php $isLast = $idx === count($breadcrumbs) - 1; ?>
      <li>
        <?php if (!$isLast && !empty($crumb['url'])): ?>
          <a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
          <span aria-hidden="true">/</span>
        <?php else: ?>
          <span class="current" aria-current="page"><?= e($crumb['label']) ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
