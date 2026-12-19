/* ==========================================================================
   hero-slider.js — Banner trang chủ: tự chuyển, nút trái/phải, chấm chọn,
   vuốt trên điện thoại, tạm dừng khi rê chuột / chạm / tab bị ẩn.
   ========================================================================== */
(() => {
  const slider = document.querySelector('[data-hero-slider]');
  if (!slider) return;

  const track = slider.querySelector('[data-hero-track]');
  const slides = Array.from(slider.querySelectorAll('[data-hero-slide]'));
  const dots = Array.from(slider.querySelectorAll('[data-hero-dot]'));
  const prevBtn = slider.querySelector('[data-hero-prev]');
  const nextBtn = slider.querySelector('[data-hero-next]');
  if (!track || slides.length < 2) return;

  const AUTOPLAY_MS = 5000;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let index = 0;
  let timer = null;
  let touchStartX = null;

  function render() {
    track.style.transform = 'translateX(-' + index * 100 + '%)';
    slides.forEach((slide, i) => {
      slide.setAttribute('aria-hidden', i === index ? 'false' : 'true');
    });
    dots.forEach((dot, i) => {
      dot.classList.toggle('is-active', i === index);
      if (i === index) {
        dot.setAttribute('aria-current', 'true');
      } else {
        dot.removeAttribute('aria-current');
      }
    });
  }

  function goTo(next) {
    index = (next + slides.length) % slides.length;
    render();
  }

  function stopAutoplay() {
    if (timer !== null) {
      window.clearInterval(timer);
      timer = null;
    }
  }

  function startAutoplay() {
    stopAutoplay();
    if (reduceMotion || document.hidden) return;
    timer = window.setInterval(() => goTo(index + 1), AUTOPLAY_MS);
  }

  function restartAutoplay() {
    startAutoplay();
  }

  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      goTo(index - 1);
      restartAutoplay();
    });
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      goTo(index + 1);
      restartAutoplay();
    });
  }
  dots.forEach((dot, i) => {
    dot.addEventListener('click', () => {
      goTo(i);
      restartAutoplay();
    });
  });

  slider.addEventListener('mouseenter', stopAutoplay);
  slider.addEventListener('mouseleave', startAutoplay);
  slider.addEventListener('focusin', stopAutoplay);
  slider.addEventListener('focusout', startAutoplay);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      stopAutoplay();
    } else {
      startAutoplay();
    }
  });

  slider.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') {
      event.preventDefault();
      goTo(index - 1);
      restartAutoplay();
    } else if (event.key === 'ArrowRight') {
      event.preventDefault();
      goTo(index + 1);
      restartAutoplay();
    }
  });

  slider.addEventListener('touchstart', (event) => {
    touchStartX = event.changedTouches[0].clientX;
    stopAutoplay();
  }, { passive: true });
  slider.addEventListener('touchend', (event) => {
    if (touchStartX === null) return;
    const deltaX = event.changedTouches[0].clientX - touchStartX;
    touchStartX = null;
    if (Math.abs(deltaX) >= 40) {
      goTo(index + (deltaX < 0 ? 1 : -1));
    }
    startAutoplay();
  }, { passive: true });

  render();
  startAutoplay();
})();
