/* ==========================================================================
   checkout.js — Guest Checkout, validate SĐT VN, COD / VietQR, lưu đơn mẫu
   ========================================================================== */
(() => {
  const root = document.querySelector('[data-checkout-page]');
  if (!root) return;

  const {
    escapeHTML, formatVND, getCart, getCartTotals, clearCart,
    generateOrderCode, saveOrder, url, config, showToast,
  } = window.DSCD;

  const form = root.querySelector('[data-checkout-form]');
  const summaryEl = root.querySelector('[data-checkout-summary]');
  const emptyEl = root.querySelector('[data-checkout-empty]');
  const gridEl = root.querySelector('[data-checkout-grid]');
  const paymentLabels = Array.from(root.querySelectorAll('.payment-option'));

  function renderSummary() {
    const items = getCart();
    if (items.length === 0) {
      if (emptyEl) emptyEl.hidden = false;
      if (gridEl) gridEl.hidden = true;
      return;
    }
    if (emptyEl) emptyEl.hidden = true;
    if (gridEl) gridEl.hidden = false;

    const totals = getCartTotals(items);
    const shipText = totals.shippingFee === 0 ? 'Miễn phí' : formatVND(totals.shippingFee);

    if (summaryEl) {
      const itemsHTML = items.map((item) => {
        const lineTotal = (Number(item.price) || 0) * (Number(item.quantity) || 1);
        return `
          <div class="cart-item" style="padding-block:10px;">
            <div class="cart-item-thumb" style="width:56px;height:56px;">
              <img src="${escapeHTML(item.image_url)}" alt="${escapeHTML(item.product_name)}" width="56" height="56">
            </div>
            <div class="cart-item-info">
              <div class="cart-item-title">${escapeHTML(item.product_name)}</div>
              <div class="cart-item-variant">${escapeHTML(item.variant_label)} × ${escapeHTML(item.quantity)}</div>
            </div>
            <strong class="tabular-nums" style="font-size:0.9rem;white-space:nowrap;">${escapeHTML(formatVND(lineTotal))}</strong>
          </div>`;
      }).join('');

      summaryEl.innerHTML = `
        <h2 class="panel-title">Đơn hàng (${totals.quantity} sản phẩm)</h2>
        <div>${itemsHTML}</div>
        <div style="margin-top:12px;">
          <div class="summary-row">
            <span>Tạm tính</span>
            <strong class="tabular-nums">${escapeHTML(formatVND(totals.subtotal))}</strong>
          </div>
          <div class="summary-row">
            <span>Phí giao hàng</span>
            <strong class="tabular-nums">${escapeHTML(shipText)}</strong>
          </div>
          <div class="summary-row total">
            <span>Tổng thanh toán</span>
            <span class="tabular-nums">${escapeHTML(formatVND(totals.total))}</span>
          </div>
        </div>
        <p class="form-hint" style="margin-top:8px;">
          ${totals.remainingForFreeShip === 0
            ? 'Đơn của bạn được miễn phí vận chuyển!'
            : `Mua thêm ${escapeHTML(formatVND(totals.remainingForFreeShip))} để được miễn phí vận chuyển (từ ${escapeHTML(formatVND(config.freeShippingThreshold))}).`}
        </p>
        <div style="margin-top:16px;">
          <button type="submit" form="checkout-form" class="btn btn-primary btn-block">Xác nhận đặt hàng</button>
        </div>
        <p class="form-hint" style="text-align:center;margin-top:8px;">Không cần đăng nhập • Đặt hàng mô phỏng (localStorage)</p>`;
    }
  }

  // Highlight selected payment method card
  paymentLabels.forEach((label) => {
    const radio = label.querySelector('input[type="radio"]');
    if (!radio) return;
    radio.addEventListener('change', () => {
      paymentLabels.forEach((l) => l.classList.remove('is-selected'));
      label.classList.add('is-selected');
    });
  });

  function setFieldError(name, message) {
    const input = form.querySelector(`[name="${name}"]`);
    const errEl = form.querySelector(`[data-error="${name}"]`);
    if (input) input.classList.toggle('is-invalid', Boolean(message));
    if (errEl) {
      errEl.textContent = message || '';
      errEl.hidden = !message;
    }
  }

  function isValidVietnamPhone(raw) {
    const cleaned = String(raw || '').replace(/[\s.-]/g, '');
    return /^(0|\+84)(3|5|7|8|9)\d{8}$/.test(cleaned);
  }

  if (form) {
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const items = getCart();
      if (items.length === 0) {
        showToast('Giỏ hàng đang trống.', 'error');
        return;
      }

      const data = new FormData(form);
      const name = String(data.get('customer_name') || '').trim();
      const phone = String(data.get('customer_phone') || '').trim();
      const province = String(data.get('province') || '').trim();
      const district = String(data.get('district') || '').trim();
      const ward = String(data.get('ward') || '').trim();
      const address = String(data.get('address_detail') || '').trim();
      const note = String(data.get('note') || '').trim();
      const paymentMethod = String(data.get('payment_method') || 'cod');

      let valid = true;
      const check = (field, cond, msg) => {
        setFieldError(field, cond ? '' : msg);
        if (!cond) valid = false;
      };

      check('customer_name', name.length >= 2, 'Vui lòng nhập họ và tên người nhận.');
      check('customer_phone', isValidVietnamPhone(phone), 'Số điện thoại Việt Nam không hợp lệ (ví dụ: 0912345678).');
      check('province', province.length >= 2, 'Vui lòng nhập Tỉnh/Thành phố.');
      check('district', district.length >= 2, 'Vui lòng nhập Quận/Huyện.');
      check('ward', ward.length >= 2, 'Vui lòng nhập Phường/Xã.');
      check('address_detail', address.length >= 5, 'Vui lòng nhập số nhà, tên đường cụ thể.');

      if (!valid) {
        showToast('Vui lòng kiểm tra lại thông tin giao hàng.', 'error');
        const firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) firstInvalid.focus();
        return;
      }

      const totals = getCartTotals(items);
      const orderCode = generateOrderCode();
      const order = {
        order_code: orderCode,
        customer_name: name,
        customer_phone: phone.replace(/[\s.-]/g, ''),
        province,
        district,
        ward,
        address_detail: address,
        note,
        payment_method: paymentMethod === 'vietqr' ? 'vietqr' : 'cod',
        payment_status: 'unpaid',
        order_status: 'pending',
        subtotal: totals.subtotal,
        shipping_fee: totals.shippingFee,
        total_amount: totals.total,
        transfer_content: orderCode,
        items: items.map((item) => ({
          product_id: item.product_id,
          product_name: item.product_name,
          variant_id: item.variant_id,
          variant_label: item.variant_label,
          sku: item.sku,
          unit_price: item.price,
          quantity: item.quantity,
          line_total: item.price * item.quantity,
        })),
        created_at: new Date().toISOString(),
      };

      saveOrder(order);
      clearCart();
      window.location.href = url('order-success.php?code=' + encodeURIComponent(orderCode));
    });
  }

  document.addEventListener('dscd:cart-updated', renderSummary);
  renderSummary();
})();
