/* ==========================================================================
   order-success.js — Đọc đơn từ MySQL (qua data-server-order) hoặc localStorage
   ========================================================================== */
(() => {
  const root = document.querySelector('[data-order-success]');
  if (!root) return;

  const {
    escapeHTML, formatVND, getLastOrder, updateOrderPaymentStatus,
    url, config, showToast,
  } = window.DSCD;

  const isFromDb = root.dataset.fromDb === '1';
  let order = null;

  if (isFromDb && root.dataset.serverOrder) {
    try {
      order = JSON.parse(root.dataset.serverOrder);
    } catch (_err) {
      order = null;
    }
  }

  if (!order && root.dataset.dbAvailable !== '1') {
    // Chỉ dùng đơn localStorage khi DB không sẵn sàng (đơn dự phòng lúc
    // checkout). DB có sẵn mà không tìm thấy đơn thì không lấy bản local
    // cũ/có thể bị chỉnh sửa để sinh QR thanh toán.
    const params = new URLSearchParams(window.location.search);
    order = getLastOrder(params.get('code') || '');
  }

  if (!order) {
    root.innerHTML = `
      <div class="empty-state" style="margin-top:16px;">
        <h2>Không tìm thấy thông tin đơn hàng</h2>
        <p>Vui lòng kiểm tra lại mã đơn hàng hoặc quay về trang sản phẩm.</p>
        <a href="${escapeHTML(url('products.php'))}" class="btn btn-primary">Xem sản phẩm</a>
      </div>`;
    return;
  }

  function normalizeAccountName(name) {
    return String(name || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .replace(/Đ/g, 'D')
      .toUpperCase()
      .replace(/\s+/g, ' ')
      .trim();
  }

  function vietQrImageUrl(currentOrder) {
    if (!config.bankBin || !config.accountNo) return '';
    const amount = String(Math.round(Number(currentOrder.total_amount) || 0));
    return 'https://img.vietqr.io/image/'
      + encodeURIComponent(config.bankBin) + '-' + encodeURIComponent(config.accountNo)
      + '-compact2.png?amount=' + encodeURIComponent(amount)
      + '&addInfo=' + encodeURIComponent(String(currentOrder.order_code || ''))
      + '&accountName=' + encodeURIComponent(normalizeAccountName(config.accountName));
  }

  function renderQRPlaceholderSvg(code) {
    const safeCode = escapeHTML(code);
    return `
      <svg viewBox="0 0 180 180" role="img" aria-label="Mã VietQR cho đơn ${safeCode}">
        <rect width="180" height="180" rx="10" fill="#ffffff" stroke="#e5dacb" stroke-width="2"/>
        <rect x="16" y="16" width="44" height="44" rx="4" fill="none" stroke="#2b2118" stroke-width="6"/>
        <rect x="28" y="28" width="20" height="20" fill="#2b2118"/>
        <rect x="120" y="16" width="44" height="44" rx="4" fill="none" stroke="#2b2118" stroke-width="6"/>
        <rect x="132" y="28" width="20" height="20" fill="#2b2118"/>
        <rect x="16" y="120" width="44" height="44" rx="4" fill="none" stroke="#2b2118" stroke-width="6"/>
        <rect x="28" y="132" width="20" height="20" fill="#2b2118"/>
        <g fill="#2b2118">
          <rect x="74" y="20" width="10" height="10"/><rect x="94" y="20" width="10" height="10"/>
          <rect x="74" y="40" width="10" height="10"/><rect x="84" y="50" width="10" height="10"/>
          <rect x="74" y="74" width="10" height="10"/><rect x="94" y="74" width="10" height="10"/>
          <rect x="114" y="74" width="10" height="10"/><rect x="134" y="74" width="10" height="10"/>
          <rect x="154" y="74" width="10" height="10"/><rect x="24" y="84" width="10" height="10"/>
          <rect x="44" y="84" width="10" height="10"/><rect x="84" y="94" width="10" height="10"/>
          <rect x="104" y="94" width="10" height="10"/><rect x="144" y="94" width="10" height="10"/>
          <rect x="74" y="114" width="10" height="10"/><rect x="94" y="114" width="10" height="10"/>
          <rect x="124" y="114" width="10" height="10"/><rect x="154" y="114" width="10" height="10"/>
          <rect x="84" y="134" width="10" height="10"/><rect x="114" y="134" width="10" height="10"/>
          <rect x="134" y="134" width="10" height="10"/><rect x="74" y="154" width="10" height="10"/>
          <rect x="104" y="154" width="10" height="10"/><rect x="144" y="154" width="10" height="10"/>
        </g>
        <rect x="66" y="78" width="48" height="24" rx="5" fill="#a63a2b"/>
        <text x="90" y="94" text-anchor="middle" font-family="system-ui, sans-serif" font-size="9" font-weight="800" fill="#ffffff">VietQR</text>
      </svg>`;
  }

  function paymentBadgeHTML(status) {
    if (status === 'customer_reported_paid') {
      return '<span class="badge badge-warning">Đã báo chuyển khoản (chờ Admin xác nhận)</span>';
    }
    if (status === 'paid') {
      return '<span class="badge badge-success">Đã xác nhận thanh toán</span>';
    }
    if (status === 'refunded') {
      return '<span class="badge badge-warning">Đã hoàn tiền</span>';
    }
    return '<span class="badge badge-danger">Chưa thanh toán</span>';
  }

  function renderOrder(currentOrder) {
    const isVietQR = currentOrder.payment_method === 'vietqr';
    const shipText = Number(currentOrder.shipping_fee) === 0 ? 'Miễn phí' : formatVND(currentOrder.shipping_fee);
    const fullAddress = `${currentOrder.address_detail}, ${currentOrder.ward}, ${currentOrder.district}, ${currentOrder.province}`;
    const zaloText = `Chào ${config.storeName}, mình vừa đặt đơn ${currentOrder.order_code} (${formatVND(currentOrder.total_amount)}).`;
    const zaloHref = `https://zalo.me/${encodeURIComponent(config.zaloPhone)}?text=${encodeURIComponent(zaloText)}`;

    const itemsRows = (currentOrder.items || []).map((item) => `
      <div class="summary-row" style="border-bottom:1px solid var(--border);padding-block:9px;">
        <span>${escapeHTML(item.product_name)} <small style="color:var(--text-muted);">(${escapeHTML(item.variant_label)} × ${escapeHTML(item.quantity)})</small></span>
        <strong class="tabular-nums">${escapeHTML(formatVND(item.line_total))}</strong>
      </div>`).join('');

    const reportAction = currentOrder.payment_status === 'unpaid'
      ? '<button type="button" class="btn btn-accent" data-mark-paid>Tôi đã chuyển khoản</button>'
      : currentOrder.payment_status === 'customer_reported_paid'
        ? '<div class="alert alert-success" style="width:100%;">Bạn đã báo chuyển khoản. Admin sẽ kiểm tra và xác nhận thủ công sớm nhất.</div>'
        : '';

    const paymentSection = isVietQR ? `
      <div class="panel" style="margin-top:18px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:14px;">
          <h2 class="panel-title" style="margin:0;">Thanh toán chuyển khoản VietQR</h2>
          ${paymentBadgeHTML(currentOrder.payment_status)}
        </div>
        ${vietQrImageUrl(currentOrder) ? `
        <div class="vietqr-card">
          <div class="qr-preview-box">
            <img data-vietqr-img src="${escapeHTML(vietQrImageUrl(currentOrder))}" alt="Mã VietQR thanh toán đơn ${escapeHTML(currentOrder.order_code)}" width="220" height="220" style="max-width:100%;height:auto;">
            <div data-vietqr-fallback hidden>
              ${renderQRPlaceholderSvg(currentOrder.order_code)}
              <div style="font-size:0.82rem;color:var(--text-muted);margin-top:8px;">Không tải được mã QR. Vui lòng chuyển khoản thủ công theo thông tin bên cạnh.</div>
            </div>
            <div style="font-size:0.78rem;color:var(--text-muted);">Nội dung: ${escapeHTML(currentOrder.order_code)}</div>
          </div>
          <div>
            <div class="bank-row"><div><div class="bank-row-label">Ngân hàng</div><div class="bank-row-val">${escapeHTML(config.bankName)}</div></div></div>
            <div class="bank-row">
              <div><div class="bank-row-label">Số tài khoản</div><div class="bank-row-val">${escapeHTML(config.accountNo)}</div></div>
              <button type="button" class="copy-btn" data-copy-text="${escapeHTML(config.accountNo)}">Sao chép</button>
            </div>
            <div class="bank-row"><div><div class="bank-row-label">Chủ tài khoản</div><div class="bank-row-val">${escapeHTML(normalizeAccountName(config.accountName))}</div></div></div>` : `
        <div class="alert alert-warning" style="margin-bottom:14px;">
          Cửa hàng chưa cấu hình tài khoản chuyển khoản VietQR. Vui lòng liên hệ ${escapeHTML(config.storeName)} qua hotline <strong>${escapeHTML(config.hotline)}</strong> hoặc Zalo để được hướng dẫn thanh toán cho đơn này.
        </div>
        <div>
          <div>`}
            <div class="bank-row">
              <div><div class="bank-row-label">Số tiền</div><div class="bank-row-val" style="color:var(--brand-primary);">${escapeHTML(formatVND(currentOrder.total_amount))}</div></div>
              <button type="button" class="copy-btn" data-copy-text="${escapeHTML(currentOrder.total_amount)}">Sao chép</button>
            </div>
            <div class="bank-row">
              <div><div class="bank-row-label">Nội dung chuyển khoản</div><div class="bank-row-val" style="color:var(--brand-primary);">${escapeHTML(currentOrder.order_code)}</div></div>
              <button type="button" class="copy-btn" data-copy-text="${escapeHTML(currentOrder.order_code)}">Sao chép</button>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:16px;">
              ${reportAction}
              <a href="${escapeHTML(zaloHref)}" target="_blank" rel="noopener noreferrer" class="btn btn-zalo">Gửi bill qua Zalo</a>
            </div>
          </div>
        </div>
      </div>`
    : `
      <div class="panel" style="margin-top:18px;">
        <h2 class="panel-title">Thanh toán khi nhận hàng (COD)</h2>
        <div class="alert alert-success">
          Cảm ơn bạn đã đặt hàng! Nhân viên ${escapeHTML(config.storeName)} sẽ liên hệ qua điện thoại / Zalo theo số <strong>${escapeHTML(currentOrder.customer_phone)}</strong> để xác nhận đơn trước khi gửi đi.
        </div>
        <div style="margin-top:14px;">
          <a href="${escapeHTML(zaloHref)}" target="_blank" rel="noopener noreferrer" class="btn btn-zalo">Nhắn Zalo kèm mã đơn</a>
        </div>
      </div>`;

    root.innerHTML = `
      <div class="success-hero">
        <div class="success-icon" aria-hidden="true">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
          </svg>
        </div>
        <h1 class="section-title">Đặt hàng thành công!</h1>
        <p class="section-subtitle">Mã đơn hàng của bạn:</p>
        <div class="order-code-pill">
          <span>${escapeHTML(currentOrder.order_code)}</span>
          <button type="button" class="copy-btn" data-copy-text="${escapeHTML(currentOrder.order_code)}">Sao chép</button>
        </div>
      </div>

      ${paymentSection}

      <div class="two-col-layout" style="margin-top:18px;">
        <div class="panel">
          <h2 class="panel-title">Thông tin giao hàng</h2>
          <dl class="pd-info-table" style="margin-top:0;border-top:0;">
            <div class="pd-info-row"><dt>Người nhận</dt><dd>${escapeHTML(currentOrder.customer_name)}</dd></div>
            <div class="pd-info-row"><dt>Số điện thoại</dt><dd>${escapeHTML(currentOrder.customer_phone)}</dd></div>
            <div class="pd-info-row"><dt>Địa chỉ</dt><dd>${escapeHTML(fullAddress)}</dd></div>
            ${currentOrder.note ? `<div class="pd-info-row"><dt>Ghi chú</dt><dd>${escapeHTML(currentOrder.note)}</dd></div>` : ''}
            <div class="pd-info-row"><dt>Thanh toán</dt><dd>${isVietQR ? 'Chuyển khoản VietQR' : 'COD (nhận hàng trả tiền)'}</dd></div>
          </dl>
        </div>

        <div class="panel">
          <h2 class="panel-title">Chi tiết đơn hàng</h2>
          ${itemsRows}
          <div class="summary-row" style="margin-top:8px;">
            <span>Tạm tính</span>
            <strong class="tabular-nums">${escapeHTML(formatVND(currentOrder.subtotal))}</strong>
          </div>
          <div class="summary-row">
            <span>Phí giao hàng</span>
            <strong class="tabular-nums">${escapeHTML(shipText)}</strong>
          </div>
          <div class="summary-row total">
            <span>Tổng thanh toán</span>
            <span class="tabular-nums">${escapeHTML(formatVND(currentOrder.total_amount))}</span>
          </div>
        </div>
      </div>

      <div style="text-align:center;margin-top:22px;">
        <a href="${escapeHTML(url('products.php'))}" class="btn btn-outline">Tiếp tục mua sắm</a>
      </div>`;
  }

  // Ảnh QR lỗi tải (mạng chậm/bị chặn): hiện dự phòng, thông tin chuyển
  // khoản thủ công bên cạnh vẫn đầy đủ để khách tự nhập.
  root.addEventListener('error', (event) => {
    const img = event.target;
    if (!img || !img.matches || !img.matches('[data-vietqr-img]')) return;
    img.hidden = true;
    const fallback = root.querySelector('[data-vietqr-fallback]');
    if (fallback) fallback.hidden = false;
  }, true);

  root.addEventListener('click', async (event) => {
    const copyBtn = event.target.closest('[data-copy-text]');
    if (copyBtn) {
      const text = copyBtn.dataset.copyText || '';
      try {
        await navigator.clipboard.writeText(text);
        showToast(`Đã sao chép: ${text}`, 'success');
      } catch (_err) {
        const temp = document.createElement('input');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        temp.remove();
        showToast(`Đã sao chép: ${text}`, 'success');
      }
      return;
    }

    const markBtn = event.target.closest('[data-mark-paid]');
    if (markBtn) {
      markBtn.disabled = true;
      if (isFromDb) {
        try {
          const res = await fetch(url('api/order-report-paid.php'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_code: order.order_code }),
          });
          const json = await res.json().catch(() => ({}));
          if (res.ok && json.ok && json.order) {
            order = json.order;
            renderOrder(order);
            showToast('Đã báo chuyển khoản thành công!', 'success');
            return;
          }
          showToast(json.error || 'Không thể cập nhật trạng thái.', 'error');
        } catch (_err) {
          showToast('Lỗi kết nối máy chủ.', 'error');
        } finally {
          markBtn.disabled = false;
        }
      } else {
        const updated = updateOrderPaymentStatus(order.order_code, 'customer_reported_paid');
        if (updated) {
          order = updated;
          renderOrder(order);
          showToast('Đã cập nhật trạng thái: Đã báo chuyển khoản', 'success');
        }
      }
    }
  });

  renderOrder(order);
})();
