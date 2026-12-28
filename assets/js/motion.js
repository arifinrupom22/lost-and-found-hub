/* ==========================================================================
   Lost & Found Hub — motion & polish layer
   Scroll progress, sticky header state, scroll reveal, stat count-up,
   card tilt and the back-to-top button.
   ========================================================================== */

(() => {
  'use strict';

  const html = document.documentElement;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* Scroll progress bar ---------------------------------------------------- */
  const progress = document.createElement('div');
  progress.className = 'scroll-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);

  /* Back to top button ----------------------------------------------------- */
  const toTop = document.createElement('button');
  toTop.type = 'button';
  toTop.className = 'to-top';
  toTop.setAttribute('aria-label', 'Back to top');
  toTop.textContent = '↑';
  document.body.appendChild(toTop);
  toTop.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
  });

  /* Scroll state ----------------------------------------------------------- */
  const header = document.querySelector('.site-header');
  let ticking = false;

  function onScroll() {
    const doc = document.documentElement;
    const max = doc.scrollHeight - window.innerHeight;
    const y = window.scrollY || doc.scrollTop || 0;

    progress.style.transform = 'scaleX(' + (max > 0 ? Math.min(Math.max(y / max, 0), 1) : 0) + ')';
    if (header) header.classList.toggle('is-scrolled', y > 14);
    toTop.classList.toggle('is-visible', y > 480);
    ticking = false;
  }

  window.addEventListener('scroll', () => {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(onScroll);
    }
  }, { passive: true });
  window.addEventListener('resize', onScroll, { passive: true });
  onScroll();

  if (reduceMotion) {
    return;
  }

  html.classList.add('motion-ready');

  /* Scroll reveal ---------------------------------------------------------- */
  const revealSelectors = [
    '.section-heading',
    '.stats-intro',
    '.stat-card',
    '.category-card',
    '.item-card',
    '.step-card',
    '.privacy-copy',
    '.privacy-list article',
    '.cta-inner > *',
    '.page-hero .container > *',
    '.filter-bar',
    '.browse-summary',
    '.detail-media',
    '.detail-body > *',
    '.claim-panel',
    '.aside-card',
    '.auth-card',
    '.auth-intro',
    '.report-form',
    '.form-aside',
    '.dashboard-head',
    '.claim-card',
    '.admin-tabs',
    '.empty-state',
    '.recent-heading',
    '.items-bottom'
  ];

  const revealEls = [];
  revealSelectors.forEach((selector) => {
    document.querySelectorAll(selector).forEach((el) => {
      if (el.closest('.lost-popup') || el.classList.contains('reveal')) return;
      revealEls.push(el);
    });
  });

  revealEls.forEach((el) => {
    el.classList.add('reveal');
    if (!el.parentElement) return;
    const siblings = [...el.parentElement.children].filter((child) => child.classList.contains('reveal'));
    const index = siblings.indexOf(el);
    el.style.setProperty('--d', (Math.min(Math.max(index, 0) % 6, 5) * 70) + 'ms');
  });

  /* Viewport checks: runs on scroll, resize and a short safety poll so the
     reveal never depends on the browser being visible. */
  const pendingReveal = new Set(revealEls);
  const pendingCounters = new Set(document.querySelectorAll('.stat-card strong'));

  function inViewport(el, ratio) {
    const rect = el.getBoundingClientRect();
    const vh = window.innerHeight || document.documentElement.clientHeight || 0;
    return rect.top < vh * ratio && rect.bottom > 0;
  }

  function checkViewport() {
    if (pendingReveal.size > 0) {
      pendingReveal.forEach((el) => {
        if (inViewport(el, 0.95)) {
          el.classList.add('is-visible');
          pendingReveal.delete(el);
        }
      });
    }

    if (pendingCounters.size > 0) {
      pendingCounters.forEach((el) => {
        if (inViewport(el, 0.95)) {
          animateNumber(el);
          pendingCounters.delete(el);
        }
      });
    }

    if (pendingReveal.size === 0 && pendingCounters.size === 0) {
      window.clearInterval(pollTimer);
      window.removeEventListener('scroll', checkViewport);
      window.removeEventListener('resize', checkViewport);
    }
  }

  function animateNumber(el) {
    const target = parseInt(String(el.textContent).replace(/[^0-9]/g, ''), 10);
    if (!Number.isFinite(target) || target <= 0) return;
    const duration = 900;
    const start = performance.now();

    const step = (now) => {
      const p = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = String(Math.round(target * eased));
      if (p < 1) window.requestAnimationFrame(step);
    };
    window.requestAnimationFrame(step);
  }

  window.addEventListener('scroll', checkViewport, { passive: true });
  window.addEventListener('resize', checkViewport, { passive: true });
  const pollTimer = window.setInterval(checkViewport, 250);
  checkViewport();
  if (pendingReveal.size === 0 && pendingCounters.size === 0) {
    window.clearInterval(pollTimer);
  }

  /* Subtle 3D tilt on cards ----------------------------------------------- */
  if (finePointer) {
    document.querySelectorAll('.item-card, .category-card').forEach((card) => {
      card.addEventListener('pointermove', (event) => {
        const rect = card.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const px = (event.clientX - rect.left) / rect.width - 0.5;
        const py = (event.clientY - rect.top) / rect.height - 0.5;
        card.style.setProperty('--ry', (px * 6).toFixed(2) + 'deg');
        card.style.setProperty('--rx', (-py * 5).toFixed(2) + 'deg');
      });
      card.addEventListener('pointerleave', () => {
        card.style.removeProperty('--rx');
        card.style.removeProperty('--ry');
      });
    });
  }
})();
