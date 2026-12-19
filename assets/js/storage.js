/* ==========================================================================
   storage.js — Wrapper localStorage an toàn, format tiền VN, escape HTML
   ========================================================================== */
window.DSCD = window.DSCD || {};

(() => {
  const CART_KEY = 'dscd_cart_v1';
  const LAST_ORDER_KEY = 'dscd_last_order_v1';
  const ORDERS_KEY = 'dscd_orders_v1';

  const body = document.body;
  // Toàn bộ cấu hình lấy từ app_config() phía PHP qua data-attribute ở thẻ body
  // (includes/header.php) — JS không tự ghi cứng phí ship/ngân hàng/hotline nữa.
  const config = {
    baseUrl: (body.dataset.baseUrl || '/').replace(/\/?$/, '/'),
    shippingFeeDefault: Number(body.dataset.shippingFee) || 0,
    freeShippingThreshold: Number(body.dataset.freeshipThreshold) || 0,
    storeName: body.dataset.storeName || '',
    hotline: body.dataset.hotline || '',
    zaloPhone: body.dataset.zaloPhone || '',
    bankName: body.dataset.bankName || '',
    bankBin: body.dataset.bankBin || '',
    accountNo: body.dataset.accountNo || '',
    accountName: body.dataset.accountName || '',
  };

  function url(path) {
    return config.baseUrl + String(path || '').replace(/^\/+/, '');
  }

  function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => {
      switch (ch) {
        case '&': return '&amp;';
        case '<': return '&lt;';
        case '>': return '&gt;';
        case '"': return '&quot;';
        case "'": return '&#39;';
        default: return ch;
      }
    });
  }

  function formatVND(amount) {
    const num = Math.max(0, Math.round(Number(amount) || 0));
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ';
  }

  function calculateShippingFee(subtotal) {
    const sub = Number(subtotal) || 0;
    if (sub <= 0 || sub >= config.freeShippingThreshold) {
      return 0;
    }
    return config.shippingFeeDefault;
  }

  function readJSON(key, fallback) {
    try {
      const raw = window.localStorage.getItem(key);
      if (!raw) return fallback;
      const parsed = JSON.parse(raw);
      return parsed ?? fallback;
    } catch (_err) {
      return fallback;
    }
  }

  function writeJSON(key, value) {
    try {
      window.localStorage.setItem(key, JSON.stringify(value));
      return true;
    } catch (_err) {
      return false;
    }
  }

  function getCart() {
    const list = readJSON(CART_KEY, []);
    return Array.isArray(list) ? list : [];
  }

  function saveCart(items) {
    const clean = Array.isArray(items) ? items : [];
    writeJSON(CART_KEY, clean);
    document.dispatchEvent(new CustomEvent('dscd:cart-updated', { detail: { items: clean } }));
  }

  function clearCart() {
    saveCart([]);
  }

  function getCartTotals(items = getCart()) {
    let quantity = 0;
    let subtotal = 0;
    for (const item of items) {
      const qty = Math.max(1, Number(item.quantity) || 1);
      const price = Math.max(0, Number(item.price) || 0);
      quantity += qty;
      subtotal += price * qty;
    }
    const shippingFee = calculateShippingFee(subtotal);
    const total = subtotal + shippingFee;
    const remainingForFreeShip = Math.max(0, config.freeShippingThreshold - subtotal);
    const progressPct = Math.min(100, Math.round((subtotal / config.freeShippingThreshold) * 100));
    return { quantity, subtotal, shippingFee, total, remainingForFreeShip, progressPct };
  }

  function generateOrderCode() {
    const now = new Date();
    const yy = String(now.getFullYear()).slice(-2);
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let suffix = '';
    for (let i = 0; i < 4; i += 1) {
      suffix += chars[Math.floor(Math.random() * chars.length)];
    }
    return `DSCD-${yy}${mm}${dd}-${suffix}`;
  }

  function saveOrder(order) {
    writeJSON(LAST_ORDER_KEY, order);
    const history = readJSON(ORDERS_KEY, []);
    const list = Array.isArray(history) ? history.filter((o) => o.order_code !== order.order_code) : [];
    list.unshift(order);
    writeJSON(ORDERS_KEY, list.slice(0, 20));
  }

  function getLastOrder(code) {
    const last = readJSON(LAST_ORDER_KEY, null);
    if (!code) return last;
    if (last && last.order_code === code) return last;
    const history = readJSON(ORDERS_KEY, []);
    if (Array.isArray(history)) {
      return history.find((o) => o.order_code === code) || null;
    }
    return null;
  }

  function updateOrderPaymentStatus(orderCode, status) {
    const order = getLastOrder(orderCode);
    if (!order) return null;
    order.payment_status = status;
    if (status === 'customer_reported_paid') {
      order.customer_reported_paid_at = new Date().toISOString();
    }
    saveOrder(order);
    return order;
  }

  window.DSCD.config = config;
  window.DSCD.url = url;
  window.DSCD.escapeHTML = escapeHTML;
  window.DSCD.formatVND = formatVND;
  window.DSCD.calculateShippingFee = calculateShippingFee;
  window.DSCD.getCart = getCart;
  window.DSCD.saveCart = saveCart;
  window.DSCD.clearCart = clearCart;
  window.DSCD.getCartTotals = getCartTotals;
  window.DSCD.generateOrderCode = generateOrderCode;
  window.DSCD.saveOrder = saveOrder;
  window.DSCD.getLastOrder = getLastOrder;
  window.DSCD.updateOrderPaymentStatus = updateOrderPaymentStatus;
})();
