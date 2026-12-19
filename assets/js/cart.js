/* ==========================================================================
   cart.js — Quản lý giỏ hàng (localStorage), Mini-cart drawer & trang cart.php
   ========================================================================== */
window.DSCD = window.DSCD || {};

(() => {
  const { escapeHTML, formatVND, getCart, saveCart, getCartTotals, url, config, showToast, openDrawer } = window.DSCD;

  function addItem(payload, openMiniCart = true) {
    const variantId = Number(payload.variantId);
    const qtyToAdd = Math.max(1, Number(payload.quantity) || 1);
    const maxStock = Number(payload.stock) || 99;
    if (!variantId) return false;

    const items = getCart();
    const existing = items.find((item) => Number(item.variant_id) === variantId);

    if (existing) {
      const nextQty = Math.min(maxStock, (Number(existing.quantity) || 1) + qtyToAdd);
      if (nextQty === existing.quantity) {
        showToast(`Bạn đã chọn tối đa ${maxStock} sản phẩm tồn kho.`, 'error');
        return false;
      }
      existing.quantity = nextQty;
    } else {
      items.push({
        product_id: Number(payload.productId),
        product_slug: String(payload.productSlug || ''),
        product_name: String(payload.productName || ''),
        image_url: String(payload.imageUrl || ''),
        variant_id: variantId,
        variant_label: String(payload.variantLabel || ''),
        sku: String(payload.sku || ''),
        price: Math.max(0, Number(payload.price) || 0),
        stock_qty: maxStock,
        quantity: Math.min(maxStock, qtyToAdd),
      });
    }

    saveCart(items);
    showToast(`Đã thêm ${payload.productName} (${payload.variantLabel}) vào giỏ`, 'success');
    if (openMiniCart) {
      openDrawer('mini-cart-drawer');
    }
    return true;
  }

  function updateQuantity(variantId, nextQty) {
    const items = getCart();
    const idx = items.findIndex((item) => Number(item.variant_id) === Number(variantId));
    if (idx === -1) return;
    if (nextQty <= 0) {
      items.splice(idx, 1);
    } else {
      const maxStock = Number(items[idx].stock_qty) || 99;
      items[idx].quantity = Math.min(maxStock, Math.max(1, nextQty));
    }
    saveCart(items);
  }

  function removeItem(variantId) {
    const items = getCart().filter((item) => Number(item.variant_id) !== Number(variantId));
    saveCart(items);
    showToast('Đã xóa sản phẩm khỏi giỏ hàng');
  }

  function renderFreeshipBox(totals) {
    if (totals.subtotal <= 0) return '';
    if (totals.remainingForFreeShip === 0) {
      return `
        <div class="freeship-box" style="margin-bottom: 12px;">
          Đơn hàng đã đủ điều kiện <strong>Miễn phí vận chuyển</strong>!
          <div class="freeship-track"><div class="freeship-fill" style="width: 100%;"></div></div>
        </div>`;
    }
    return `
      <div class="freeship-box" style="margin-bottom: 12px;">
        Mua thêm <strong>${escapeHTML(formatVND(totals.remainingForFreeShip))}</strong> để được <strong>miễn phí ship</strong> (đơn từ ${escapeHTML(formatVND(config.freeShippingThreshold))}).
        <div class="freeship-track"><div class="freeship-fill" style="width: ${totals.progressPct}%;"></div></div>
      </div>`;
  }

  function renderCartItemHTML(item, compact = false) {
    const productHref = url('product.php?slug=' + encodeURIComponent(item.product_slug || ''));
    const lineTotal = (Number(item.price) || 0) * (Number(item.quantity) || 1);
    return `
      <div class="cart-item" data-variant-id="${escapeHTML(item.variant_id)}">
        <a href="${escapeHTML(productHref)}" class="cart-item-thumb">
          <img src="${escapeHTML(item.image_url)}" alt="${escapeHTML(item.product_name)}" width="72" height="72">
        </a>
        <div class="cart-item-info">
          <a href="${escapeHTML(productHref)}" class="cart-item-title">${escapeHTML(item.product_name)}</a>
          <div class="cart-item-variant">Quy cách: ${escapeHTML(item.variant_label)} • ${escapeHTML(formatVND(item.price))}</div>
          <div class="cart-item-bottom">
            <div class="qty-stepper ${compact ? 'qty-stepper-sm' : ''}">
              <button type="button" class="qty-btn" data-cart-dec="${escapeHTML(item.variant_id)}" aria-label="Giảm số lượng">−</button>
              <input type="text" class="qty-input" value="${escapeHTML(item.quantity)}" readonly aria-label="Số lượng">
              <button type="button" class="qty-btn" data-cart-inc="${escapeHTML(item.variant_id)}" aria-label="Tăng số lượng">+</button>
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
              <span class="cart-item-price">${escapeHTML(formatVND(lineTotal))}</span>
              <button type="button" class="cart-remove-btn" data-cart-remove="${escapeHTML(item.variant_id)}" aria-label="Xóa ${escapeHTML(item.product_name)}">Xóa</button>
            </div>
          </div>
        </div>
      </div>`;
  }

  function renderBadgesAndMiniCart() {
    const items = getCart();
    const totals = getCartTotals(items);

    document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
      badge.textContent = String(totals.quantity);
      badge.classList.toggle('is-empty', totals.quantity === 0);
    });

    const countEl = document.querySelector('[data-mini-cart-count]');
    if (countEl) countEl.textContent = String(totals.quantity);

    const freeshipEl = document.querySelector('[data-mini-cart-freeship]');
    const listEl = document.querySelector('[data-mini-cart-items]');
    const footerEl = document.querySelector('[data-mini-cart-footer]');
    const subtotalEl = document.querySelector('[data-mini-cart-subtotal]');

    if (listEl) {
      if (items.length === 0) {
        if (freeshipEl) freeshipEl.innerHTML = '';
        listEl.innerHTML = `
          <div class="empty-state" style="padding: 28px 16px;">
            <h3>Giỏ hàng đang trống</h3>
            <p>Khám phá đặc sản Châu Đốc và chọn quy cách bạn thích.</p>
            <a href="${escapeHTML(url('products.php'))}" class="btn btn-primary btn-sm">Xem sản phẩm</a>
          </div>`;
        if (footerEl) footerEl.style.display = 'none';
      } else {
        if (freeshipEl) freeshipEl.innerHTML = renderFreeshipBox(totals);
        listEl.innerHTML = items.map((item) => renderCartItemHTML(item, true)).join('');
        if (footerEl) footerEl.style.display = '';
        if (subtotalEl) subtotalEl.textContent = formatVND(totals.subtotal);
      }
    }
  }

  function renderCartPage() {
    const root = document.querySelector('[data-cart-page]');
    if (!root) return;

    const items = getCart();
    const totals = getCartTotals(items);

    if (items.length === 0) {
      root.innerHTML = `
        <div class="empty-state">
          <h2>Giỏ hàng của bạn đang trống</h2>
          <p>Hãy chọn vài món mắm Châu Đốc, khô cá lóc đồng hoặc đường thốt nốt Bảy Núi nhé.</p>
          <a href="${escapeHTML(url('products.php'))}" class="btn btn-primary">Tiếp tục mua sắm</a>
        </div>`;
      return;
    }

    const shipLabel = totals.shippingFee === 0 ? 'Miễn phí' : formatVND(totals.shippingFee);
    root.innerHTML = `
      <div class="two-col-layout">
        <div class="panel">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
            <h2 class="panel-title" style="margin:0;">Sản phẩm (${totals.quantity})</h2>
            <button type="button" class="cart-remove-btn" data-cart-clear>Xóa tất cả</button>
          </div>
          ${renderFreeshipBox(totals)}
          <div>
            ${items.map((item) => renderCartItemHTML(item, false)).join('')}
          </div>
          <div style="margin-top:16px;">
            <a href="${escapeHTML(url('products.php'))}" class="section-link">← Tiếp tục chọn đặc sản</a>
          </div>
        </div>

        <div class="panel sticky-summary">
          <h2 class="panel-title">Tóm tắt đơn hàng</h2>
          <div class="summary-row">
            <span>Tạm tính</span>
            <strong class="tabular-nums">${escapeHTML(formatVND(totals.subtotal))}</strong>
          </div>
          <div class="summary-row">
            <span>Phí giao hàng dự kiến</span>
            <strong class="tabular-nums">${escapeHTML(shipLabel)}</strong>
          </div>
          <div class="summary-row total">
            <span>Tổng thanh toán</span>
            <span class="tabular-nums">${escapeHTML(formatVND(totals.total))}</span>
          </div>
          <p class="form-hint" style="margin-top:8px;">Miễn phí ship cho đơn từ ${escapeHTML(formatVND(config.freeShippingThreshold))}. Thanh toán COD hoặc chuyển khoản VietQR.</p>
          <div style="margin-top:16px;">
            <a href="${escapeHTML(url('checkout.php'))}" class="btn btn-primary btn-block">Tiến hành đặt hàng</a>
          </div>
        </div>
      </div>`;
  }

  // Delegated events
  document.addEventListener('click', (event) => {
    const quickAdd = event.target.closest('[data-quick-add]');
    if (quickAdd) {
      event.preventDefault();
      addItem({
        productId: quickAdd.dataset.productId,
        productSlug: quickAdd.dataset.productSlug,
        productName: quickAdd.dataset.productName,
        imageUrl: quickAdd.dataset.imageUrl,
        variantId: quickAdd.dataset.variantId,
        variantLabel: quickAdd.dataset.variantLabel,
        sku: quickAdd.dataset.sku,
        price: quickAdd.dataset.price,
        stock: quickAdd.dataset.stock,
        quantity: 1,
      }, true);
      return;
    }

    const inc = event.target.closest('[data-cart-inc]');
    if (inc) {
      const id = Number(inc.dataset.cartInc);
      const item = getCart().find((i) => Number(i.variant_id) === id);
      if (item) updateQuantity(id, (Number(item.quantity) || 1) + 1);
      return;
    }

    const dec = event.target.closest('[data-cart-dec]');
    if (dec) {
      const id = Number(dec.dataset.cartDec);
      const item = getCart().find((i) => Number(i.variant_id) === id);
      if (item) updateQuantity(id, (Number(item.quantity) || 1) - 1);
      return;
    }

    const rem = event.target.closest('[data-cart-remove]');
    if (rem) {
      removeItem(Number(rem.dataset.cartRemove));
      return;
    }

    if (event.target.closest('[data-cart-clear]')) {
      window.DSCD.clearCart();
      showToast('Đã làm trống giỏ hàng');
    }
  });

  document.addEventListener('dscd:cart-updated', () => {
    renderBadgesAndMiniCart();
    renderCartPage();
  });

  renderBadgesAndMiniCart();
  renderCartPage();

  window.DSCD.addToCart = addItem;
})();
