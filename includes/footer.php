<?php
declare(strict_types=1);

$cfg = app_config();
$categoriesFooter = get_categories();
$extraScripts = $extraScripts ?? [];
?>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <h2 class="footer-title"><?= e($cfg['store_name']) ?></h2>
          <p class="footer-desc">
            Chuyên cung cấp đặc sản chính gốc Châu Đốc — An Giang: mắm cá linh, mắm cá sặc, mắm thái, khô cá lóc đồng, đường thốt nốt Bảy Núi và tung lò mò. Đóng gói hút chân không cẩn thận, giao nhanh toàn quốc.
          </p>
        </div>

        <div>
          <h2 class="footer-title">Danh mục</h2>
          <ul class="footer-links">
            <?php foreach ($categoriesFooter as $cat): ?>
              <li><a href="<?= e(url('products.php?category=' . urlencode($cat['slug']))) ?>"><?= e($cat['name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div>
          <h2 class="footer-title">Hỗ trợ &amp; Chính sách</h2>
          <ul class="footer-links">
            <li><a href="<?= e(url('about.php')) ?>">Giới thiệu cửa hàng</a></li>
            <li><a href="<?= e(url('policy.php')) ?>">Giao hàng &amp; đổi trả thực phẩm</a></li>
            <li><a href="<?= e(url('cart.php')) ?>">Giỏ hàng của tôi</a></li>
            <li><a href="<?= e(url('contact.php')) ?>">Liên hệ đặt sỉ / quà biếu</a></li>
          </ul>
        </div>

        <div>
          <h2 class="footer-title">Liên hệ</h2>
          <ul class="footer-links">
            <li>Địa chỉ: <?= e($cfg['store_address']) ?></li>
            <li>Hotline: <a href="tel:<?= e($cfg['hotline_tel']) ?>"><?= e($cfg['hotline']) ?></a></li>
            <li>Zalo: <a href="<?= e(zalo_link('Chào Đặc Sản Châu Đốc, mình cần tư vấn đặt hàng.')) ?>" target="_blank" rel="noopener noreferrer"><?= e($cfg['hotline']) ?></a></li>
            <li>Giờ mở cửa: <?= e($cfg['opening_hours']) ?></li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>© <?= date('Y') ?> <?= e($cfg['store_name']) ?> — An Giang. Giao diện thử nghiệm (Giai đoạn 1 • Mock Data).</span>
        <span>Hỗ trợ COD &amp; chuyển khoản VietQR</span>
      </div>
    </div>
  </footer>

  <!-- Floating Contact Buttons -->
  <div class="floating-contact" aria-label="Liên hệ nhanh">
    <a href="<?= e(zalo_link('Chào Đặc Sản Châu Đốc, mình muốn tư vấn sản phẩm.')) ?>"
       class="float-btn float-btn-zalo"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Chat Zalo">Zalo</a>
    <a href="tel:<?= e($cfg['hotline_tel']) ?>"
       class="float-btn float-btn-phone"
       aria-label="Gọi Hotline <?= e($cfg['hotline']) ?>">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.86.32 1.7.59 2.5a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.58-1.16a2 2 0 0 1 2.11-.45c.8.27 1.64.47 2.5.59A2 2 0 0 1 22 16.92z"></path>
      </svg>
    </a>
  </div>

  <!-- Shared Drawer Backdrop -->
  <div class="drawer-backdrop" data-drawer-backdrop aria-hidden="true"></div>

  <!-- Mobile Navigation Drawer -->
  <aside id="mobile-menu-drawer" class="drawer drawer-left" aria-label="Menu di động" aria-hidden="true">
    <div class="drawer-header">
      <span class="drawer-title"><?= e($cfg['store_name']) ?></span>
      <button type="button" class="icon-btn" data-drawer-close aria-label="Đóng menu">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>
    <div class="drawer-body">
      <nav class="mobile-nav-list">
        <a href="<?= e(url('index.php')) ?>" class="<?= ($activeNav ?? '') === 'home' ? 'is-active' : '' ?>">Trang chủ</a>
        <a href="<?= e(url('products.php')) ?>" class="<?= ($activeNav ?? '') === 'products' ? 'is-active' : '' ?>">Tất cả sản phẩm</a>
        <a href="<?= e(url('cart.php')) ?>" class="<?= ($activeNav ?? '') === 'cart' ? 'is-active' : '' ?>">Giỏ hàng</a>
        <a href="<?= e(url('about.php')) ?>" class="<?= ($activeNav ?? '') === 'about' ? 'is-active' : '' ?>">Giới thiệu</a>
        <a href="<?= e(url('policy.php')) ?>" class="<?= ($activeNav ?? '') === 'policy' ? 'is-active' : '' ?>">Chính sách giao hàng &amp; đổi trả</a>
        <a href="<?= e(url('contact.php')) ?>" class="<?= ($activeNav ?? '') === 'contact' ? 'is-active' : '' ?>">Liên hệ</a>
      </nav>

      <div class="mobile-nav-section-title">Danh mục nổi bật</div>
      <nav class="mobile-nav-list">
        <?php foreach ($categoriesFooter as $cat): ?>
          <a href="<?= e(url('products.php?category=' . urlencode($cat['slug']))) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="drawer-footer">
      <a href="tel:<?= e($cfg['hotline_tel']) ?>" class="btn btn-primary btn-block">Gọi <?= e($cfg['hotline']) ?></a>
    </div>
  </aside>

  <!-- Mini-cart Drawer -->
  <aside id="mini-cart-drawer" class="drawer drawer-right" aria-label="Giỏ hàng nhanh" aria-hidden="true">
    <div class="drawer-header">
      <span class="drawer-title">Giỏ hàng (<span data-mini-cart-count>0</span>)</span>
      <button type="button" class="icon-btn" data-drawer-close aria-label="Đóng giỏ hàng">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>
    <div class="drawer-body">
      <div data-mini-cart-freeship></div>
      <div data-mini-cart-items></div>
    </div>
    <div class="drawer-footer" data-mini-cart-footer>
      <div class="summary-row">
        <span>Tạm tính</span>
        <strong class="tabular-nums" data-mini-cart-subtotal>0đ</strong>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 10px;">
        <a href="<?= e(url('cart.php')) ?>" class="btn btn-outline btn-sm">Xem giỏ hàng</a>
        <a href="<?= e(url('checkout.php')) ?>" class="btn btn-primary btn-sm">Đặt hàng</a>
      </div>
    </div>
  </aside>

  <!-- Toast Container -->
  <div class="toast-container" data-toast-container aria-live="polite" aria-atomic="true"></div>

  <!-- Core Scripts (ES6+ Vanilla JS) -->
  <script src="<?= e(asset_url('assets/js/storage.js')) ?>" defer></script>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>" defer></script>
  <script src="<?= e(asset_url('assets/js/cart.js')) ?>" defer></script>
  <?php foreach ($extraScripts as $scriptPath): ?>
    <script src="<?= e(asset_url($scriptPath)) ?>" defer></script>
  <?php endforeach; ?>
</body>
</html>
