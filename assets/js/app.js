/* ==========================================================================
   app.js — Drawers (menu mobile, mini-cart), Toast notification, helpers
   ========================================================================== */
window.DSCD = window.DSCD || {};

(() => {
  const backdrop = document.querySelector('[data-drawer-backdrop]');
  let activeDrawer = null;

  function openDrawer(id) {
    const target = document.getElementById(id);
    if (!target) return;
    if (activeDrawer && activeDrawer !== target) {
      closeDrawers();
    }
    activeDrawer = target;
    target.classList.add('is-open');
    target.setAttribute('aria-hidden', 'false');
    if (backdrop) {
      backdrop.classList.add('is-open');
      backdrop.setAttribute('aria-hidden', 'false');
    }
    document.body.style.overflow = 'hidden';
  }

  function closeDrawers() {
    document.querySelectorAll('.drawer.is-open').forEach((drawer) => {
      drawer.classList.remove('is-open');
      drawer.setAttribute('aria-hidden', 'true');
    });
    if (backdrop) {
      backdrop.classList.remove('is-open');
      backdrop.setAttribute('aria-hidden', 'true');
    }
    document.body.style.overflow = '';
    activeDrawer = null;
  }

  function showToast(message, type = 'default') {
    const container = document.querySelector('[data-toast-container]');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'toast' + (type === 'success' ? ' toast-success' : type === 'error' ? ' toast-error' : '');
    el.textContent = String(message || '');
    container.appendChild(el);
    requestAnimationFrame(() => el.classList.add('is-visible'));
    window.setTimeout(() => {
      el.classList.remove('is-visible');
      window.setTimeout(() => el.remove(), 260);
    }, 2600);
  }

  document.addEventListener('click', (event) => {
    const openBtn = event.target.closest('[data-drawer-open]');
    if (openBtn) {
      event.preventDefault();
      openDrawer(openBtn.getAttribute('data-drawer-open'));
      return;
    }

    if (event.target.closest('[data-drawer-close]') || event.target === backdrop) {
      closeDrawers();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && activeDrawer) {
      closeDrawers();
    }
  });

  // Sort select redirect on products.php
  const sortSelect = document.querySelector('[data-catalog-sort]');
  if (sortSelect) {
    sortSelect.addEventListener('change', () => {
      const form = sortSelect.closest('form');
      if (form) form.submit();
    });
  }

  window.DSCD.openDrawer = openDrawer;
  window.DSCD.closeDrawers = closeDrawers;
  window.DSCD.showToast = showToast;
})();
