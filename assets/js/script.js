(() => {
  'use strict';

  const menuButton = document.querySelector('.menu-toggle');
  const navLinks = document.querySelector('.nav-links');
  const toast = document.querySelector('#toast');
  const toastMessage = toast ? toast.querySelector('.toast-message') : null;
  let toastTimer;

  function showNotice(message) {
    if (!toast || !toastMessage) return;
    toastMessage.textContent = message;
    toast.classList.add('show');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toast.classList.remove('show'), 5000);
  }

  /* ----------------------------------------------------------------- */
  /* Mobile navigation                                                  */
  /* ----------------------------------------------------------------- */

  if (menuButton && navLinks) {
    menuButton.addEventListener('click', () => {
      const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
      menuButton.setAttribute('aria-expanded', String(!isOpen));
      menuButton.setAttribute('aria-label', isOpen ? 'Open navigation menu' : 'Close navigation menu');
      navLinks.classList.toggle('open', !isOpen);
    });

    navLinks.addEventListener('click', (event) => {
      if (event.target.closest('a')) {
        navLinks.classList.remove('open');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Open navigation menu');
      }
    });
  }

  if (toast) {
    const closeButton = toast.querySelector('.toast-close');
    if (closeButton) {
      closeButton.addEventListener('click', () => {
        toast.classList.remove('show');
        window.clearTimeout(toastTimer);
      });
    }
  }

  /* ----------------------------------------------------------------- */
  /* Homepage category filtering                                        */
  /* ----------------------------------------------------------------- */

  const categoryButtons = [...document.querySelectorAll('.category-card[data-category]')];
  const itemCards = [...document.querySelectorAll('.item-card[data-category]')];
  const filterReset = document.querySelector('.filter-reset');
  const emptyState = document.querySelector('.empty-state[data-filter-target]');

  function filterCategory(category) {
    categoryButtons.forEach((button) => {
      const selected = button.dataset.category === category;
      button.classList.toggle('active', selected);
      button.setAttribute('aria-pressed', String(selected));
    });

    itemCards.forEach((card) => {
      card.hidden = Boolean(category) && card.dataset.category !== category;
    });

    if (emptyState) {
      emptyState.hidden = !category || itemCards.some((card) => card.dataset.category === category);
    }

    if (filterReset) {
      filterReset.hidden = !category;
    }
  }

  categoryButtons.forEach((button) => {
    button.setAttribute('aria-pressed', 'false');
    button.addEventListener('click', (event) => {
      event.preventDefault();
      filterCategory(button.dataset.category);
      const target = document.querySelector('#recent');
      if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  if (filterReset) {
    filterReset.addEventListener('click', (event) => {
      event.preventDefault();
      filterCategory('');
    });
  }

  /* ----------------------------------------------------------------- */
  /* Report form: live status toggle + validation feedback             */
  /* ----------------------------------------------------------------- */

  document.querySelectorAll('.status-option input[name="status"]').forEach((radio) => {
    radio.addEventListener('change', () => {
      document.querySelectorAll('.status-option').forEach((option) => {
        option.classList.toggle('is-active', option.querySelector('input').checked);
      });
    });
  });

  document.querySelectorAll('.report-form, .claim-form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const invalidField = form.querySelector(':invalid');

      if (invalidField) {
        event.preventDefault();
        invalidField.reportValidity();
        invalidField.focus();

        const label = form.querySelector('label[for="' + invalidField.id + '"]');
        if (label) {
          label.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        showNotice('Please complete the highlighted fields before submitting.');
        return;
      }

      const submit = form.querySelector('button[type="submit"]');
      if (submit) {
        submit.disabled = true;
        submit.textContent = 'Saving…';
      }
    });
  });

  /* ----------------------------------------------------------------- */
  /* Image fallback: hide broken remote photos                         */
  /* ----------------------------------------------------------------- */

  document.querySelectorAll('.item-photo, .campus-photo').forEach((image) => {
    image.addEventListener('error', () => image.remove());
  });

  /* ----------------------------------------------------------------- */
  /* Homepage: recently lost popup                                      */
  /* ----------------------------------------------------------------- */

  const lostPopup = document.querySelector('#lost-popup');
  if (lostPopup) {
    const slides = [...lostPopup.querySelectorAll('.lost-popup-slide')];
    const dots = [...lostPopup.querySelectorAll('.lost-popup-dot')];
    const counter = lostPopup.querySelector('.lost-popup-count b');
    const prevButton = lostPopup.querySelector('.lost-popup-prev');
    const nextButton = lostPopup.querySelector('.lost-popup-next');
    const card = lostPopup.querySelector('.lost-popup-card');
    let current = 0;
    let autoTimer;
    let isOpen = false;

    function showSlide(index) {
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => slide.classList.toggle('is-active', i === current));
      dots.forEach((dot, i) => dot.classList.toggle('is-active', i === current));
      if (counter) counter.textContent = String(current + 1);
    }

    function stopAuto() {
      window.clearInterval(autoTimer);
    }

    function startAuto() {
      stopAuto();
      if (slides.length > 1) {
        autoTimer = window.setInterval(() => showSlide(current + 1), 4500);
      }
    }

    function openPopup() {
      isOpen = true;
      lostPopup.classList.add('is-open');
      lostPopup.setAttribute('aria-hidden', 'false');
      document.body.classList.add('popup-open');
      if (card) card.focus({ preventScroll: true });
      startAuto();
    }

    function closePopup() {
      isOpen = false;
      stopAuto();
      if (lostPopup.contains(document.activeElement)) {
        document.activeElement.blur();
      }
      lostPopup.classList.remove('is-open');
      lostPopup.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('popup-open');
    }

    lostPopup.querySelectorAll('[data-popup-close]').forEach((el) => {
      el.addEventListener('click', closePopup);
    });

    if (prevButton) {
      prevButton.addEventListener('click', () => { showSlide(current - 1); startAuto(); });
    }
    if (nextButton) {
      nextButton.addEventListener('click', () => { showSlide(current + 1); startAuto(); });
    }
    dots.forEach((dot) => {
      dot.addEventListener('click', () => { showSlide(Number(dot.dataset.dot)); startAuto(); });
    });

    lostPopup.addEventListener('mouseenter', stopAuto);
    lostPopup.addEventListener('mouseleave', () => { if (isOpen) startAuto(); });

    document.addEventListener('keydown', (event) => {
      if (!isOpen) return;
      if (event.key === 'Escape') closePopup();
      if (event.key === 'ArrowLeft') { showSlide(current - 1); startAuto(); }
      if (event.key === 'ArrowRight') { showSlide(current + 1); startAuto(); }
    });

    lostPopup.querySelectorAll('.lost-popup-media img').forEach((image) => {
      image.addEventListener('error', () => {
        const media = image.parentElement;
        image.remove();
        if (media && !media.querySelector('.lost-popup-placeholder')) {
          const placeholder = document.createElement('div');
          placeholder.className = 'lost-popup-placeholder';
          placeholder.setAttribute('aria-hidden', 'true');
          placeholder.innerHTML = '<span>⌕</span><small>No photo yet</small>';
          media.appendChild(placeholder);
        }
      });
    });

    window.setTimeout(openPopup, 500);
  }

  /* ----------------------------------------------------------------- */
  /* Footer year                                                        */
  /* ----------------------------------------------------------------- */

  const year = document.querySelector('#year');
  if (year) {
    year.textContent = new Date().getFullYear();
  }
})();
