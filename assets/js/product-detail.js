/* ==========================================================================
   product-detail.js — Gallery ảnh, chọn biến thể 500g/1kg, Thêm giỏ & Mua ngay
   ========================================================================== */
(() => {
  const root = document.querySelector('[data-product-detail]');
  if (!root) return;

  const { formatVND, addToCart, url } = window.DSCD;

  const mainImage = root.querySelector('[data-gallery-main]');
  const thumbBtns = Array.from(root.querySelectorAll('[data-gallery-thumb]'));
  const variantBtns = Array.from(root.querySelectorAll('[data-variant-btn]'));
  const priceCurrentEl = root.querySelector('[data-pd-price]');
  const priceCompareEl = root.querySelector('[data-pd-compare]');
  const stockEl = root.querySelector('[data-pd-stock]');
  const skuEl = root.querySelector('[data-pd-sku]');
  const qtyInput = root.querySelector('[data-pd-qty]');
  const decBtn = root.querySelector('[data-pd-dec]');
  const incBtn = root.querySelector('[data-pd-inc]');

  const addBtns = Array.from(document.querySelectorAll('[data-pd-add]'));
  const buyNowBtns = Array.from(document.querySelectorAll('[data-pd-buy-now]'));

  let selectedVariant = null;

  function getMaxStock() {
    return selectedVariant ? Math.max(0, Number(selectedVariant.stock_qty) || 0) : 0;
  }

  function applyVariant(btn) {
    variantBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
    selectedVariant = {
      id: Number(btn.dataset.variantId),
      label: btn.dataset.label || '',
      sku: btn.dataset.sku || '',
      price: Number(btn.dataset.price) || 0,
      compareAtPrice: btn.dataset.comparePrice ? Number(btn.dataset.comparePrice) : null,
      stock_qty: Number(btn.dataset.stock) || 0,
    };

    if (priceCurrentEl) {
      priceCurrentEl.textContent = formatVND(selectedVariant.price);
    }

    if (priceCompareEl) {
      if (selectedVariant.compareAtPrice && selectedVariant.compareAtPrice > selectedVariant.price) {
        priceCompareEl.textContent = formatVND(selectedVariant.compareAtPrice);
        priceCompareEl.hidden = false;
      } else {
        priceCompareEl.textContent = '';
        priceCompareEl.hidden = true;
      }
    }

    if (skuEl) {
      skuEl.textContent = selectedVariant.sku;
    }

    const inStock = selectedVariant.stock_qty > 0;
    if (stockEl) {
      if (inStock) {
        stockEl.textContent = `Còn hàng (${selectedVariant.stock_qty} sản phẩm)`;
        stockEl.style.color = 'var(--success)';
      } else {
        stockEl.textContent = 'Tạm hết hàng';
        stockEl.style.color = 'var(--danger)';
      }
    }

    if (qtyInput) {
      const current = Math.max(1, Number(qtyInput.value) || 1);
      qtyInput.value = String(inStock ? Math.min(current, selectedVariant.stock_qty) : 1);
    }

    addBtns.forEach((b) => { b.disabled = !inStock; });
    buyNowBtns.forEach((b) => { b.disabled = !inStock; });
  }

  // Gallery switcher
  thumbBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      thumbBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      if (mainImage) {
        mainImage.src = btn.dataset.imageSrc;
        mainImage.alt = btn.dataset.imageAlt || mainImage.alt;
      }
    });
  });

  // Variant selector
  variantBtns.forEach((btn) => {
    btn.addEventListener('click', () => applyVariant(btn));
  });

  if (variantBtns.length > 0) {
    const initial = variantBtns.find((b) => b.classList.contains('is-active')) || variantBtns[0];
    applyVariant(initial);
  }

  // Qty stepper
  if (decBtn && qtyInput) {
    decBtn.addEventListener('click', () => {
      const current = Math.max(1, Number(qtyInput.value) || 1);
      qtyInput.value = String(Math.max(1, current - 1));
    });
  }

  if (incBtn && qtyInput) {
    incBtn.addEventListener('click', () => {
      const max = getMaxStock() || 1;
      const current = Math.max(1, Number(qtyInput.value) || 1);
      qtyInput.value = String(Math.min(max, current + 1));
    });
  }

  function buildPayload() {
    if (!selectedVariant) return null;
    return {
      productId: root.dataset.productId,
      productSlug: root.dataset.productSlug,
      productName: root.dataset.productName,
      imageUrl: root.dataset.primaryImage,
      variantId: selectedVariant.id,
      variantLabel: selectedVariant.label,
      sku: selectedVariant.sku,
      price: selectedVariant.price,
      stock: selectedVariant.stock_qty,
      quantity: qtyInput ? Math.max(1, Number(qtyInput.value) || 1) : 1,
    };
  }

  addBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const payload = buildPayload();
      if (payload) addToCart(payload, true);
    });
  });

  buyNowBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const payload = buildPayload();
      if (payload && addToCart(payload, false)) {
        window.location.href = url('checkout.php');
      }
    });
  });
})();
