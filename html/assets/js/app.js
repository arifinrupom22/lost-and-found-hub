/* ==========================================================================
   Lost & Found Hub — static HTML edition
   Shared shell, motion engine and page logic. Works without any backend.
   ========================================================================== */

(() => {
  'use strict';

  const LFH = window.LFH;
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ------------------------------------------------------------------ */
  /* Toast                                                               */
  /* ------------------------------------------------------------------ */

  let toastTimer;
  function toast(message, type) {
    const el = $('#toast');
    if (!el) return;
    const msg = $('.toast-message', el);
    const icon = $('.toast-icon', el);
    if (msg) msg.textContent = message;
    el.classList.remove('is-error', 'is-success');
    if (icon) icon.textContent = type === 'error' ? '!' : type === 'success' ? '✓' : 'i';
    if (type === 'error') el.classList.add('is-error');
    if (type === 'success') el.classList.add('is-success');
    el.classList.add('show');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => el.classList.remove('show'), 4500);
  }

  const toastClose = $('#toast .toast-close');
  if (toastClose) toastClose.addEventListener('click', () => $('#toast').classList.remove('show'));

  /* ------------------------------------------------------------------ */
  /* Shared helpers                                                      */
  /* ------------------------------------------------------------------ */

  function initials(name) {
    const parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return '?';
    return (parts[0][0] + (parts[1] ? parts[1][0] : '')).toUpperCase();
  }

  function catInfo(name) {
    return LFH.CATEGORIES.find((c) => c.name === name) || LFH.CATEGORIES[LFH.CATEGORIES.length - 1];
  }

  function catSlug(name) {
    const c = catInfo(name);
    return 'cat-' + (c ? c.icon : 'other');
  }

  function artVisual(item, size) {
    const c = catInfo(item.category);
    const svg = c && c.svg ? c.svg : '<circle cx="16" cy="16" r="8"/>';
    const extra = size === 'lg' ? ' style="font-size:96px"' : '';
    return '<div class="item-art ' + catSlug(item.category) + '" aria-hidden="true"' + extra + '>'
      + '<svg viewBox="0 0 32 32" fill="none" stroke="rgba(255,255,255,.94)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' + svg + '</svg>'
      + '</div>';
  }

  function itemVisual(item) {
    if (item.image) {
      return '<img class="item-photo" src="' + LFH.esc(item.image) + '" alt="' + LFH.esc(item.title) + '" loading="lazy">';
    }
    return artVisual(item);
  }

  function itemUrl(item) {
    return 'item.html?type=' + encodeURIComponent(item.type) + '&id=' + encodeURIComponent(item.id);
  }

  function itemCard(item) {
    const typeLabel = item.type === 'found' ? 'FOUND' : 'LOST';
    const typeClass = item.type === 'found' ? 'status-found' : 'status-lost';
    const reunited = item.state === 'reunited';
    const cat = catInfo(item.category);
    const label = cat ? String(item.category).toUpperCase().slice(0, 14) : '';
    return '<article class="item-card reveal" data-category="' + LFH.esc(item.category) + '">'
      + '<a class="item-visual" href="' + itemUrl(item) + '" aria-label="View ' + LFH.esc(item.title) + '">'
      + itemVisual(item)
      + '<span class="item-status ' + typeClass + '">' + typeLabel + '</span>'
      + (reunited ? '<span class="item-status status-reunited">REUNITED</span>' : '<span class="visual-label">' + LFH.esc(label) + '</span>')
      + '</a>'
      + '<div class="item-body">'
      + '<div class="item-category">' + LFH.esc(item.category) + ' <span>·</span> ' + (item.type === 'found' ? 'Found' : 'Lost') + '</div>'
      + '<h3><a href="' + itemUrl(item) + '">' + LFH.esc(item.title) + '</a></h3>'
      + '<div class="item-meta"><span>⌖ ' + LFH.esc(item.location) + '</span><span>◷ ' + LFH.timeAgo(item.createdAt) + '</span></div>'
      + '<a class="item-link" href="' + itemUrl(item) + '">View details <span>↗</span></a>'
      + '</div></article>';
  }

  function safeNext(fallback) {
    const params = new URLSearchParams(location.search);
    const next = params.get('next');
    if (next && /^[a-z0-9._-]+\.html(\?[^#]*)?$/i.test(next)) return next;
    return fallback;
  }

  function go(url) {
    window.location.href = url;
  }

  /* ------------------------------------------------------------------ */
  /* Auth-aware header                                                   */
  /* ------------------------------------------------------------------ */

  function renderAuthNav() {
    const wrap = $('[data-auth-nav]');
    if (!wrap) return;
    const user = LFH.currentUser();
    if (!user) {
      wrap.innerHTML = '<a class="btn btn-quiet btn-sm" href="login.html">Log in</a>'
        + '<a class="btn btn-primary btn-sm" href="signup.html">Get started <span class="arr">↗</span></a>';
      return;
    }
    const isAdmin = user.role === 'admin';
    const profileHref = isAdmin ? 'admin.html' : 'my-items.html';
    const profileTitle = isAdmin ? 'Admin panel' : 'My items';
    const extraLink = isAdmin
      ? ''
      : '<a class="btn btn-quiet btn-sm" href="settings.html">Settings</a>';
    const profileLink = '<a class="nav-user" href="' + profileHref + '" title="' + profileTitle + '"><span class="avatar">' + LFH.esc(initials(user.name)) + '</span><span>' + LFH.esc(user.name.split(' ')[0]) + '</span></a>';
    wrap.innerHTML = profileLink + extraLink
      + '<button class="btn btn-primary btn-sm" type="button" data-logout>Log out</button>';
  }

  function initLogout() {
    document.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-logout]');
      if (!btn) return;
      event.preventDefault();
      LFH.logout();
      toast('You are logged out.', 'info');
      window.setTimeout(() => go('index.html'), 400);
    });
  }

  /* ------------------------------------------------------------------ */
  /* Motion engine                                                       */
  /* ------------------------------------------------------------------ */

  const REVEAL_SELECTORS = [
    '.section-head', '.hero-note', '.stats-intro', '.stat-card', '.category-card', '.item-card',
    '.step-card', '.campus-content > *', '.privacy-copy', '.privacy-list article',
    '.cta-inner > *', '.filter-bar', '.browse-summary', '.detail-media', '.detail-body > *',
    '.claim-panel', '.aside-card', '.aside-panel', '.report-form', '.auth-card', '.auth-intro',
    '.dash-head', '.mini-stat', '.claim-card', '.table-wrap', '.settings-card', '.faq-card',
    '.items-bottom', '.empty-state', '.page-hero .container > *', '.ticker',
  ];

  const pendingReveals = new Set();
  const pendingCounters = new Set();
  let viewportTimer = null;

  function inView(el, margin) {
    const rect = el.getBoundingClientRect();
    const vh = window.innerHeight || document.documentElement.clientHeight || 0;
    return rect.top < vh - (margin || 0) && rect.bottom > 0;
  }

  function checkViewport() {
    pendingReveals.forEach((el) => {
      if (inView(el, 30)) {
        el.classList.add('is-visible');
        pendingReveals.delete(el);
      }
    });
    pendingCounters.forEach((el) => {
      if (inView(el, 40)) {
        pendingCounters.delete(el);
        runCounter(el);
      }
    });
    if (!pendingReveals.size && !pendingCounters.size && viewportTimer) {
      window.clearInterval(viewportTimer);
      viewportTimer = null;
    }
  }

  function ensureViewportWatcher() {
    if (!viewportTimer) viewportTimer = window.setInterval(checkViewport, 180);
  }

  function revealElement(el, index) {
    if (el.dataset.revealDone) return;
    el.dataset.revealDone = '1';
    el.classList.add('reveal');
    if (!el.style.getPropertyValue('--d')) {
      el.style.setProperty('--d', (Math.min(index % 6, 5) * 70) + 'ms');
    }
    if (reduceMotion) {
      el.classList.add('is-visible');
      return;
    }
    pendingReveals.add(el);
    ensureViewportWatcher();
  }

  function activateReveals(scope) {
    const root = scope || document;
    REVEAL_SELECTORS.forEach((selector) => {
      $$(selector, root).forEach((el, i) => {
        if (el.closest('.toast')) return;
        revealElement(el, i);
      });
    });
    // Dynamic item cards past their own stagger window.
    $$('.items-grid .item-card', root).forEach((el, i) => {
      el.style.setProperty('--d', (Math.min(i % 6, 5) * 70) + 'ms');
    });
    checkViewport();
  }

  function runCounter(el) {
    const target = parseInt(el.dataset.count, 10);
    if (!Number.isFinite(target)) return;
    if (reduceMotion) { el.textContent = String(target); return; }
    const duration = 1100;
    const start = Date.now();
    const timer = window.setInterval(() => {
      const p = Math.min((Date.now() - start) / duration, 1);
      const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = String(Math.round(target * eased));
      if (p >= 1) window.clearInterval(timer);
    }, 16);
  }

  function initCounters(scope) {
    $$('[data-count]', scope || document).forEach((el) => {
      if (el.dataset.countInit === '1') return;
      const target = parseInt(el.dataset.count, 10);
      if (!Number.isFinite(target)) return;
      el.dataset.countInit = '1';
      if (reduceMotion) { el.textContent = String(target); return; }
      pendingCounters.add(el);
      ensureViewportWatcher();
    });
  }

  function initTilt(scope) {
    if (reduceMotion || !finePointer) return;
    $$('.category-card, .item-card', scope || document).forEach((card) => {
      if (card.dataset.tiltDone) return;
      card.dataset.tiltDone = '1';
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

  function initShell() {
    document.documentElement.classList.add('motion-ready');

    /* Mobile menu */
    const menuButton = $('.menu-toggle');
    const navLinks = $('.nav-links');
    if (menuButton && navLinks) {
      menuButton.addEventListener('click', () => {
        const open = menuButton.getAttribute('aria-expanded') === 'true';
        menuButton.setAttribute('aria-expanded', String(!open));
        menuButton.setAttribute('aria-label', open ? 'Open navigation menu' : 'Close navigation menu');
        navLinks.classList.toggle('open', !open);
      });
      navLinks.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
          navLinks.classList.remove('open');
          menuButton.setAttribute('aria-expanded', 'false');
        }
      });
    }

    /* Scroll progress + header + back-to-top */
    const progress = document.createElement('div');
    progress.className = 'scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progress);

    const toTop = document.createElement('button');
    toTop.type = 'button';
    toTop.className = 'to-top';
    toTop.setAttribute('aria-label', 'Back to top');
    toTop.textContent = '↑';
    document.body.appendChild(toTop);
    toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));

    const header = $('.site-header');
    const campusPhoto = $('.campus-photo');
    let ticking = false;
    function onScroll() {
      const doc = document.documentElement;
      const max = doc.scrollHeight - window.innerHeight;
      const y = window.scrollY || doc.scrollTop || 0;
      progress.style.transform = 'scaleX(' + (max > 0 ? Math.min(Math.max(y / max, 0), 1) : 0) + ')';
      if (header) header.classList.toggle('is-scrolled', y > 14);
      toTop.classList.toggle('is-visible', y > 560);
      if (campusPhoto && !reduceMotion) {
        const rect = campusPhoto.parentElement.getBoundingClientRect();
        if (rect.top < window.innerHeight && rect.bottom > 0) {
          const shift = (window.innerHeight - rect.top) * 0.05;
          campusPhoto.style.transform = 'translate3d(0,' + Math.max(-30, Math.min(30, shift - 20)).toFixed(1) + 'px,0)';
        }
      }
      ticking = false;
    }
    window.addEventListener('scroll', () => {
      if (!ticking) {
        ticking = true;
        window.setTimeout(() => {
          onScroll();
          checkViewport();
          ticking = false;
        }, 16);
      }
    }, { passive: true });
    window.addEventListener('resize', () => { onScroll(); checkViewport(); }, { passive: true });
    onScroll();

    /* Hero pointer parallax */
    const heroArt = $('.hero-art');
    if (heroArt && finePointer && !reduceMotion) {
      const hero = heroArt.closest('.hero') || heroArt;
      hero.addEventListener('pointermove', (event) => {
        const rect = hero.getBoundingClientRect();
        const px = (event.clientX - rect.left) / rect.width - 0.5;
        const py = (event.clientY - rect.top) / rect.height - 0.5;
        heroArt.style.setProperty('--px', (px * -16).toFixed(1) + 'px');
        heroArt.style.setProperty('--py', (py * -12).toFixed(1) + 'px');
      });
      hero.addEventListener('pointerleave', () => {
        heroArt.style.setProperty('--px', '0px');
        heroArt.style.setProperty('--py', '0px');
      });
    }

    renderAuthNav();
    initLogout();
    activateReveals();
    initCounters();
    initTilt();

    const year = $('#year');
    if (year) year.textContent = String(new Date().getFullYear());
  }

  /* ------------------------------------------------------------------ */
  /* Page: Home                                                          */
  /* ------------------------------------------------------------------ */

  function initHome() {
    const stats = LFH.getStats();
    const statMap = { lost: stats.lost, found: stats.found, reunited: stats.reunited, members: stats.members };
    Object.keys(statMap).forEach((key) => {
      const el = $('[data-stat="' + key + '"]');
      if (el) { el.dataset.count = String(statMap[key]); el.textContent = reduceMotion ? String(statMap[key]) : '0'; }
    });
    initCounters();

    /* Ticker */
    const ticker = $('#ticker-track');
    if (ticker) {
      const pool = LFH.getItems().slice(0, 8);
      const build = () => {
        const rows = pool.map((item) => {
          const kind = item.state === 'reunited' ? 'done' : item.type;
          const tag = kind === 'lost' ? 'LOST' : kind === 'found' ? 'FOUND' : 'REUNITED';
          return '<span class="ticker-item ' + kind + '"><b>' + tag + '</b><i></i>' + LFH.esc(item.title) + ' — ' + LFH.esc(item.location) + '</span><span class="ticker-sep">✦</span>';
        }).join('');
        return '<div class="ticker-group">' + rows + '</div>';
      };
      ticker.innerHTML = build() + build();
    }

    /* Categories */
    const catGrid = $('#category-grid');
    if (catGrid) {
      const all = LFH.getItems();
      catGrid.innerHTML = LFH.CATEGORIES.map((cat) => {
        const count = all.filter((i) => i.category === cat.name).length;
        return '<a class="category-card" href="browse.html?category=' + encodeURIComponent(cat.name) + '">'
          + '<span class="category-icon icon-' + cat.tone + '"><svg viewBox="0 0 32 32">' + cat.svg + '</svg></span>'
          + '<h3>' + LFH.esc(cat.name) + '</h3>'
          + '<small>' + LFH.esc(cat.hint) + ' · ' + count + ' listed</small>'
          + '<i>↗</i></a>';
      }).join('');
      initTilt(catGrid);
      activateReveals(catGrid);
    }

    /* Recent items with chips */
    const recentGrid = $('#recent-grid');
    if (recentGrid) {
      let filter = 'all';
      const renderRecent = () => {
        let items = LFH.getItems();
        if (filter === 'lost') items = items.filter((i) => i.type === 'lost');
        else if (filter === 'found') items = items.filter((i) => i.type === 'found');
        else if (filter === 'reunited') items = items.filter((i) => i.state === 'reunited');
        items = items.slice(0, 6);
        recentGrid.innerHTML = items.length
          ? items.map(itemCard).join('')
          : '<div class="empty-state"><strong>Nothing here yet</strong><p>No listings match this filter.</p></div>';
        recentGrid.classList.remove('pop-anim');
        void recentGrid.offsetWidth;
        recentGrid.classList.add('pop-anim');
        activateReveals(recentGrid);
        initTilt(recentGrid);
      };
      $$('#recent-chips .chip-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          filter = btn.dataset.filter || 'all';
          $$('#recent-chips .chip-btn').forEach((b) => b.classList.toggle('is-active', b === btn));
          renderRecent();
        });
      });
      renderRecent();
      const count = $('#recent-count');
      if (count) count.textContent = String(LFH.getStats().total);
    }

    initMapLost();
  }

  /* ------------------------------------------------------------------ */
  /* Intro: centred logo video, then a curtain reveal into the home page  */
  /* ------------------------------------------------------------------ */

  function initIntro() {
    const intro = $('#intro');
    if (!intro) return;
    let seen = false;
    try { seen = sessionStorage.getItem('lfh_intro_seen') === '1'; } catch (e) {}
    if (seen || reduceMotion) {
      if (intro.parentNode) intro.remove();
      document.body.classList.remove('intro-open');
      return;
    }

    const body = document.body;
    body.classList.add('intro-open');
    const video = $('#intro-video', intro);
    const flaps = $$('.reveal-flaps i', intro);
    const TAU = Math.PI * 2;
    const VIDEO_MS = 4300;   /* how long the logo video runs first */
    const FLAP_AT = 1650;    /* curtain starts to pull toward the nodes */
    const SETTLE_MS = 2350;  /* site is visible: items slide in */
    const TOTAL_MS = 3000;   /* reveal finished */
    const timers = [];
    let fallbackTimer = 0;
    let phase = 'video';
    const after = (ms, fn) => timers.push(window.setTimeout(fn, ms));
    const clearTimers = () => { timers.splice(0).forEach((id) => window.clearTimeout(id)); };

    /* Five dark wedges from the centre tile the viewport exactly; each one
       pulls outward toward a pentagon node to uncover the site underneath. */
    const WEDGE_ANGLES = [54, 126, 198, 270, 342].map((deg) => (deg * Math.PI) / 180);
    function paintFlaps() {
      if (!flaps.length) return;
      const W = window.innerWidth;
      const H = window.innerHeight;
      const cx = W / 2;
      const cy = H / 2;
      const corners = [
        { a: Math.atan2(-H / 2, W / 2), x: W, y: 0 },
        { a: Math.atan2(H / 2, W / 2), x: W, y: H },
        { a: Math.atan2(H / 2, -W / 2), x: 0, y: H },
        { a: Math.atan2(-H / 2, -W / 2), x: 0, y: 0 }
      ].map((c) => ({ x: c.x, y: c.y, a: c.a < 0 ? c.a + TAU : c.a }));
      function edge(angle) {
        const dx = Math.cos(angle);
        const dy = Math.sin(angle);
        const tx = Math.abs(dx) > 1e-6 ? W / 2 / Math.abs(dx) : Infinity;
        const ty = Math.abs(dy) > 1e-6 ? H / 2 / Math.abs(dy) : Infinity;
        const t = Math.min(tx, ty);
        return [cx + dx * t, cy + dy * t];
      }
      const pct = (pt) => ((pt[0] / W) * 100).toFixed(3) + '% ' + ((pt[1] / H) * 100).toFixed(3) + '%';
      flaps.forEach((flap, i) => {
        const a1 = WEDGE_ANGLES[i];
        const a2 = i === flaps.length - 1 ? WEDGE_ANGLES[0] + TAU : WEDGE_ANGLES[i + 1];
        const pts = [[cx, cy], edge(a1)];
        corners.forEach((c) => {
          let ca = c.a;
          if (ca <= a1) ca += TAU;
          if (ca > a1 && ca < a2) pts.push([c.x, c.y]);
        });
        pts.push(edge(a2));
        flap.style.clipPath = 'polygon(' + pts.map(pct).join(', ') + ')';
        const mid = (a1 + a2) / 2;
        flap.style.setProperty('--tx', (Math.cos(mid) * W * 0.62).toFixed(1) + 'px');
        flap.style.setProperty('--ty', (Math.sin(mid) * H * 0.62).toFixed(1) + 'px');
      });
    }

    function settle() {
      body.classList.remove('intro-open');
      body.classList.add('intro-settled');
    }
    function finish() {
      if (phase === 'done') return;
      phase = 'done';
      clearTimers();
      window.clearTimeout(fallbackTimer);
      try { sessionStorage.setItem('lfh_intro_seen', '1'); } catch (e) {}
      if (!body.classList.contains('intro-settled')) settle();
      intro.classList.add('is-leaving');
      window.setTimeout(() => { if (intro.parentNode) intro.remove(); }, 420);
    }
    function reveal() {
      if (phase !== 'video') return;
      phase = 'reveal';
      clearTimers();
      window.clearTimeout(fallbackTimer);
      intro.classList.add('is-revealing');
      after(FLAP_AT, () => intro.classList.add('is-opening'));
      after(SETTLE_MS, settle);
      after(TOTAL_MS, finish);
    }

    paintFlaps();
    window.addEventListener('resize', paintFlaps);
    intro.addEventListener('click', finish);
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') finish(); });

    if (!video) { after(700, reveal); return; }
    let videoStarted = false;
    video.addEventListener('playing', () => {
      if (videoStarted) return;
      videoStarted = true;
      window.clearTimeout(fallbackTimer);
      after(VIDEO_MS, reveal);
    }, { once: true });
    video.addEventListener('ended', reveal, { once: true });
    let failed = false;
    function fallback() {
      if (failed || videoStarted || phase !== 'video') return;
      failed = true;
      window.clearTimeout(fallbackTimer);
      after(1400, reveal);
    }
    video.addEventListener('error', fallback, { once: true });
    $$('source', video).forEach((src) => src.addEventListener('error', fallback, { once: true }));
    fallbackTimer = window.setTimeout(fallback, 1600);
    try {
      const play = video.play();
      if (play && typeof play.catch === 'function') play.catch(() => fallback());
    } catch (e) { fallback(); }
  }

  /* ------------------------------------------------------------------ */
  /* Home hero: lost items pop up on the map, then swipe                 */
  /* ------------------------------------------------------------------ */

  function initMapLost() {
    const mapCard = $('#map-card');
    if (!mapCard) return;
    const viewport = $('.map-viewport', mapCard);
    if (!viewport) return;
    const items = LFH.getItems().filter((i) => i.type === 'lost' && i.state === 'open').slice(0, 6);
    if (!items.length) return;

    const layer = document.createElement('div');
    layer.className = 'map-lost';
    layer.innerHTML = ''
      + '<button class="map-lost-nav map-lost-prev" type="button" aria-label="Previous lost item">‹</button>'
      + '<div class="map-lost-stage">'
      + items.map((item) => '<a class="map-lost-card is-hidden" href="' + itemUrl(item) + '" aria-label="' + LFH.esc(item.title) + '">'
        + '<div class="map-lost-media">' + itemVisual(item) + '<span class="map-lost-badge"><i></i>LOST</span></div>'
        + '<div class="map-lost-body"><strong>' + LFH.esc(item.title) + '</strong><span>⌖ ' + LFH.esc(item.location) + '</span></div>'
        + '</a>').join('')
      + '</div>'
      + '<button class="map-lost-nav map-lost-next" type="button" aria-label="Next lost item">›</button>'
      + '<div class="map-lost-dots">'
      + items.map((item, i) => '<button class="map-lost-dot" type="button" data-lost-dot="' + i + '" aria-label="Show ' + LFH.esc(item.title) + '"></button>').join('')
      + '</div>';
    viewport.appendChild(layer);

    const blips = document.createElement('div');
    blips.className = 'lost-blips';
    blips.setAttribute('aria-hidden', 'true');
    blips.innerHTML = '<span style="--x:20%;--y:54%;--dl:.05s"></span><span style="--x:48%;--y:38%;--dl:.45s"></span><span style="--x:78%;--y:28%;--dl:.85s"></span>';
    viewport.appendChild(blips);

    const cards = $$('.map-lost-card', layer);
    const dots = $$('.map-lost-dot', layer);
    const prevBtn = $('.map-lost-prev', layer);
    const nextBtn = $('.map-lost-next', layer);
    const dotsWrap = $('.map-lost-dots', layer);
    const n = items.length;
    if (n < 2) {
      if (prevBtn) prevBtn.hidden = true;
      if (nextBtn) nextBtn.hidden = true;
      if (dotsWrap) dotsWrap.hidden = true;
    }

    let current = -1;
    let timer = null;
    let paused = false;

    function paint() {
      cards.forEach((card, i) => {
        card.classList.remove('is-center', 'is-left', 'is-right', 'is-hidden');
        if (current < 0) { card.classList.add('is-hidden'); return; }
        const pos = (i - current + n) % n;
        if (pos === 0) card.classList.add('is-center');
        else if (n > 1 && pos === 1) card.classList.add('is-right');
        else if (n > 2 && pos === n - 1) card.classList.add('is-left');
        else card.classList.add('is-hidden');
      });
      dots.forEach((dot, i) => dot.classList.toggle('is-active', i === current));
      mapCard.classList.toggle('is-lost', current >= 0);
    }

    function schedule(ms) {
      window.clearTimeout(timer);
      if (paused) return;
      timer = window.setTimeout(tick, ms);
    }

    function tick() {
      if (paused) return;
      if (current < 0) current = 0;
      else if (current >= n - 1) current = -1;
      else current += 1;
      paint();
      schedule(current < 0 ? 3200 : 2700);
    }

    function goto(index) {
      current = ((index % n) + n) % n;
      paint();
      schedule(2700);
    }

    if (prevBtn) prevBtn.addEventListener('click', (event) => { event.preventDefault(); goto((current < 0 ? 0 : current) - 1); });
    if (nextBtn) nextBtn.addEventListener('click', (event) => { event.preventDefault(); goto((current < 0 ? 0 : current) + 1); });
    dots.forEach((dot) => dot.addEventListener('click', () => goto(Number(dot.dataset.lostDot))));

    /* Swipe left / right */
    let startX = null;
    layer.addEventListener('pointerdown', (event) => {
      if (event.target.closest('.map-lost-nav, .map-lost-dot')) return;
      startX = event.clientX;
    });
    layer.addEventListener('pointerup', (event) => {
      if (startX === null) return;
      const dx = event.clientX - startX;
      startX = null;
      if (Math.abs(dx) < 36) return;
      if (current < 0) { goto(dx < 0 ? 0 : n - 1); return; }
      goto(dx < 0 ? current + 1 : current - 1);
    });
    layer.addEventListener('pointercancel', () => { startX = null; });

    /* Pause auto-play while the map is hovered or focused */
    if (finePointer) {
      mapCard.addEventListener('pointerenter', () => { paused = true; window.clearTimeout(timer); });
      mapCard.addEventListener('pointerleave', () => { paused = false; schedule(1600); });
    }
    mapCard.addEventListener('focusin', () => { paused = true; window.clearTimeout(timer); });
    mapCard.addEventListener('focusout', () => { paused = false; schedule(1600); });
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) { window.clearTimeout(timer); paused = true; }
      else { paused = false; schedule(1200); }
    });

    paint();
    if (reduceMotion) {
      current = 0;
      paint();
      return;
    }
    schedule(2400);
  }

  /* ------------------------------------------------------------------ */
  /* Page: Browse                                                        */
  /* ------------------------------------------------------------------ */

  function initBrowse() {
    const form = $('#filter-form');
    const grid = $('#browse-grid');
    const summary = $('#browse-summary-text');
    const chipsWrap = $('#browse-chips');
    const resetBtn = $('#filter-reset');
    const searchInput = $('#search');
    const categorySelect = $('#category');
    const statusSelect = $('#status');

    if (categorySelect) {
      categorySelect.innerHTML = '<option value="">All categories</option>'
        + LFH.CATEGORIES.map((c) => '<option value="' + LFH.esc(c.name) + '">' + LFH.esc(c.name) + '</option>').join('');
    }

    const params = new URLSearchParams(location.search);
    const state = {
      search: params.get('search') || '',
      category: params.get('category') || '',
      status: params.get('status') || '',
    };
    if (searchInput) searchInput.value = state.search;
    if (statusSelect) statusSelect.value = state.status;
    if (categorySelect) categorySelect.value = state.category;

    function syncUrl() {
      const next = new URLSearchParams();
      if (state.search) next.set('search', state.search);
      if (state.category) next.set('category', state.category);
      if (state.status) next.set('status', state.status);
      const qs = next.toString();
      history.replaceState(null, '', 'browse.html' + (qs ? '?' + qs : ''));
    }

    function renderChips() {
      if (!chipsWrap) return;
      const parts = [];
      if (state.category) parts.push('<span class="chip">' + LFH.esc(state.category) + ' <button type="button" data-clear="category" aria-label="Remove category filter">×</button></span>');
      if (state.status) parts.push('<span class="chip">' + LFH.esc(state.status === 'lost' ? 'Lost' : 'Found') + ' <button type="button" data-clear="status" aria-label="Remove status filter">×</button></span>');
      if (state.search) parts.push('<span class="chip">“' + LFH.esc(state.search) + '” <button type="button" data-clear="search" aria-label="Remove search term">×</button></span>');
      chipsWrap.innerHTML = parts.join('');
    }

    function render() {
      const items = LFH.listItems(state);
      const total = LFH.getStats().total;
      if (summary) {
        summary.innerHTML = '<strong>' + items.length + '</strong> ' + (items.length === 1 ? 'listing' : 'listings') + ' shown'
          + (items.length !== total ? ' of ' + total + ' total' : '') + '.';
      }
      grid.innerHTML = items.length
        ? items.map(itemCard).join('')
        : '<div class="empty-state"><strong>No items match those filters</strong><p>Try clearing the filters, or report an item of your own.</p><a class="btn btn-primary" href="report.html">Report an item <span class="arr">↗</span></a></div>';
      grid.classList.remove('pop-anim');
      void grid.offsetWidth;
      grid.classList.add('pop-anim');
      activateReveals(grid);
      initTilt(grid);
      renderChips();
      if (resetBtn) resetBtn.hidden = !(state.search || state.category || state.status);
      syncUrl();
    }

    let debounce;
    if (searchInput) {
      searchInput.addEventListener('input', () => {
        window.clearTimeout(debounce);
        debounce = window.setTimeout(() => { state.search = searchInput.value.trim(); render(); }, 220);
      });
    }
    if (categorySelect) categorySelect.addEventListener('change', () => { state.category = categorySelect.value; render(); });
    if (statusSelect) statusSelect.addEventListener('change', () => { state.status = statusSelect.value; render(); });
    if (form) form.addEventListener('submit', (event) => { event.preventDefault(); render(); });
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        state.search = ''; state.category = ''; state.status = '';
        if (searchInput) searchInput.value = '';
        if (categorySelect) categorySelect.value = '';
        if (statusSelect) statusSelect.value = '';
        render();
      });
    }
    if (chipsWrap) {
      chipsWrap.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-clear]');
        if (!btn) return;
        const key = btn.dataset.clear;
        state[key] = '';
        if (key === 'search' && searchInput) searchInput.value = '';
        if (key === 'category' && categorySelect) categorySelect.value = '';
        if (key === 'status' && statusSelect) statusSelect.value = '';
        render();
      });
    }

    render();
  }

  /* ------------------------------------------------------------------ */
  /* Page: Item detail                                                   */
  /* ------------------------------------------------------------------ */

  function initItem() {
    const params = new URLSearchParams(location.search);
    const id = Number(params.get('id') || 0);
    const item = id ? LFH.getItem(id) : null;
    const root = $('#detail-root');

    if (!item) {
      root.innerHTML = '<section class="page-hero"><div class="container"><span class="kicker">404</span><h1>That listing is not here</h1><p>It may have been removed by its owner.</p></div></section>'
        + '<section class="section-pad"><div class="container"><a class="btn btn-primary" href="browse.html">Back to the board <span class="arr">↗</span></a></div></section>';
      return;
    }

    const user = LFH.currentUser();
    const isOwner = !!user && user.role !== 'admin' && item.ownerId === user.id;
    const isAdmin = !!user && user.role === 'admin';
    const typeLabel = item.type === 'found' ? 'FOUND' : 'LOST';
    const typeClass = item.type === 'found' ? 'status-found' : 'status-lost';
    const reunited = item.state === 'reunited';
    const reporter = LFH.userById(item.ownerId);
    const reporterName = reporter ? reporter.name : 'Campus Community';
    document.title = item.title + ' — Lost & Found Hub';

    /* Claim panel body */
    function claimPanel() {
      const myClaim = user ? LFH.userClaimForItem(item.id, user.id) : null;
      const reunitedNow = item.state === 'reunited';
      if (item.type !== 'found') {
        return '<div class="claim-done"><span>⌕</span><div><h2>This is a lost item listing</h2><p>Ownership claims are accepted on found item listings. If you have found this item, please report it as found.</p><div class="claim-actions"><a class="btn btn-outline btn-sm" href="report.html?type=found">Report a found item <span class="arr">↗</span></a></div></div></div>';
      }
      if (reunitedNow) {
        return '<div class="claim-done approved"><span>✓</span><div><h2>Already reunited</h2><p>This listing has been marked as reunited. Thanks for keeping the board up to date.</p></div></div>';
      }
      if (isAdmin) {
        return '<div class="claim-done"><span>◷</span><div><h2>Admin view</h2><p>Ownership claims are reviewed from the admin panel.</p><div class="claim-actions"><a class="btn btn-teal btn-sm" href="admin.html">Open admin panel <span class="arr">↗</span></a></div></div></div>';
      }
      if (!user) {
        return '<h2>This looks like your item?</h2><p>Log in or create an account to submit an ownership claim. Your contact details stay private.</p><div class="claim-actions"><a class="btn btn-primary" href="login.html?next=' + encodeURIComponent('item.html?type=' + item.type + '&id=' + item.id) + '">Log in to claim <span class="arr">↗</span></a><a class="btn btn-outline" href="signup.html">Create account</a></div>';
      }
      if (myClaim) {
        if (myClaim.status === 'Approved') {
          return '<div class="claim-done approved"><span>✓</span><div><h2>Claim approved</h2><p>A campus admin approved your claim for this item. You can now contact the finder to arrange a safe handover.</p>'
            + (myClaim.remark ? '<p class="claim-remark">Admin note: ' + LFH.esc(myClaim.remark) + '</p>' : '') + '</div></div>';
        }
        if (myClaim.status === 'Rejected') {
          return '<div class="claim-done rejected"><span>×</span><div><h2>Claim rejected</h2><p>A campus admin rejected your claim for this item.</p>'
            + (myClaim.remark ? '<p class="claim-remark">Admin note: ' + LFH.esc(myClaim.remark) + '</p>' : '') + '</div></div>';
        }
        return '<div class="claim-done"><span>◷</span><div><h2>Claim received</h2><p>Your claim for this item is already submitted. A campus admin will review it shortly.</p></div></div>';
      }
      if (isOwner) {
        return '<div class="claim-done"><span>↗</span><div><h2>You reported this item</h2><p>You can mark it as reunited from the manage card once it is back with its owner.</p></div></div>';
      }
      return '<h2>Is this yours?</h2><p>Describe the item and where you last saw it. Claims are reviewed before any details are shared.</p>'
        + '<form class="claim-form" id="claim-form" novalidate>'
        + '<div class="field"><label for="proof">How can you prove it is yours? <span class="req">*</span></label>'
        + '<textarea class="textarea" id="proof" rows="4" placeholder="Describe the item and the exact spot where you last had it…"></textarea>'
        + '<p class="field-error" id="proof-error" hidden></p></div>'
        + '<div><button class="btn btn-primary" type="submit">Submit claim <span class="arr">↗</span></button></div>'
        + '</form>';
    }

    function render() {
      const reunitedNow = item.state === 'reunited';
      const claims = item.type === 'found' ? LFH.claimsForItem(item.id) : [];
      const related = LFH.getItems().filter((i) => i.id !== item.id && (i.category === item.category || i.type === item.type)).slice(0, 3);
      root.innerHTML = ''
        + '<section class="page-hero"><div class="container">'
        + '<nav class="breadcrumb" aria-label="Breadcrumb"><a href="browse.html">Board</a> <span>/</span> <a href="browse.html?category=' + encodeURIComponent(item.category) + '">' + LFH.esc(item.category) + '</a> <span>/</span> <span aria-current="page">' + LFH.esc(item.title) + '</span></nav>'
        + '</div></section>'
        + '<section class="section-pad"><div class="container detail-layout">'
        + '<div class="detail-main">'
        + '<div class="detail-media">' + itemVisual(item)
        + '<span class="item-status ' + typeClass + '">' + typeLabel + '</span>'
        + (reunitedNow ? '<span class="item-status status-reunited">REUNITED</span>' : '')
        + '</div>'
        + '<div class="detail-body"><span class="kicker">' + LFH.esc(item.category) + '</span><h1>' + LFH.esc(item.title) + '</h1>'
        + '<div class="detail-meta">'
        + '<span>⌖ <strong>' + LFH.esc(item.location) + '</strong></span>'
        + '<span>◷ ' + (item.type === 'lost' ? 'Last seen' : 'Found on') + ' ' + LFH.formatDate(item.happenedOn) + '</span>'
        + '<span>↗ Posted ' + LFH.timeAgo(item.createdAt) + '</span>'
        + '</div>'
        + '<div class="detail-desc"><h2>Description</h2><p>' + LFH.esc(item.description || 'No extra details were added to this listing.') + '</p></div>'
        + '<div class="claim-panel" id="claim-panel">' + claimPanel() + '</div>'
        + '</div></div>'
        + '<aside class="detail-aside">'
        + '<div class="aside-card"><span class="kicker">Reported by</span><div class="reporter"><span class="avatar">' + LFH.esc(initials(reporterName)) + '</span><div><strong>' + LFH.esc(reporterName) + '</strong><small>Campus member</small></div></div>'
        + '<p class="aside-note-text">Contact details are shared only after a claim is approved.</p></div>'
        + (isOwner && !reunitedNow
          ? '<div class="aside-card"><span class="kicker">Manage listing</span><p class="aside-note-text">You reported this item. Mark it as reunited once it is back with you.</p><button class="btn btn-outline btn-block" type="button" id="reunite-btn" style="margin-top:12px">Mark as reunited ✓</button></div>'
          : '')
        + (item.type === 'found'
          ? '<div class="aside-card"><span class="kicker">Claims</span><p class="aside-note-text">' + claims.length + ' ' + (claims.length === 1 ? 'claim has' : 'claims have') + ' been submitted for this listing.</p></div>'
          : '')
        + '<div class="aside-card"><span class="kicker">Safe practices</span><ul class="mini-list"><li>Meet in a public, well-lit place.</li><li>Confirm identifying details before handover.</li><li>Never share payment details or OTPs.</li></ul></div>'
        + '</aside></div></section>'
        + (related.length
          ? '<section class="section-pad related-section"><div class="container"><div class="section-head"><div><span class="kicker">You may also like</span><h2>Similar listings</h2></div><a class="text-link" href="browse.html">Browse all <span>↗</span></a></div><div class="items-grid">' + related.map(itemCard).join('') + '</div></div></section>'
          : '');

      activateReveals(root);
      initTilt(root);
      bindItemEvents();
      updateClaimCount();
    }

    function updateClaimCount() {
      const countEl = $('.detail-aside .aside-card:nth-child(2) .aside-note-text');
      if (item.type === 'found' && countEl && countEl.textContent.includes('claim')) {
        const n = LFH.claimsForItem(item.id).length;
        countEl.textContent = n + ' ' + (n === 1 ? 'claim has' : 'claims have') + ' been submitted for this listing.';
      }
    }

    function bindItemEvents() {
      const claimForm = $('#claim-form');
      if (claimForm) {
        claimForm.addEventListener('submit', (event) => {
          event.preventDefault();
          const proofEl = $('#proof');
          const errorEl = $('#proof-error');
          const value = proofEl ? proofEl.value.trim() : '';
          if (value.length < 15) {
            if (errorEl) { errorEl.textContent = 'Please describe the item in a little more detail (at least 15 characters).'; errorEl.hidden = false; }
            if (proofEl) { proofEl.classList.add('invalid'); proofEl.focus(); }
            return;
          }
          const res = LFH.createClaim(item.id, user.id, value);
          if (!res.ok) {
            if (errorEl) { errorEl.textContent = res.error; errorEl.hidden = false; }
            return;
          }
          toast('Claim submitted. A campus admin will review it shortly.', 'success');
          const panel = $('#claim-panel');
          if (panel) { panel.innerHTML = claimPanel(); panel.classList.remove('pop-anim'); void panel.offsetWidth; panel.classList.add('pop-anim'); }
          updateClaimCount();
        });
        const proofEl = $('#proof');
        if (proofEl) proofEl.addEventListener('input', () => { proofEl.classList.remove('invalid'); const e = $('#proof-error'); if (e) e.hidden = true; });
      }

      const reuniteBtn = $('#reunite-btn');
      if (reuniteBtn) {
        reuniteBtn.addEventListener('click', () => {
          LFH.updateItemState(item.id, 'reunited');
          item.state = 'reunited';
          toast('This listing is now marked as reunited. Thank you!', 'success');
          render();
        });
      }
    }

    render();
  }

  /* ------------------------------------------------------------------ */
  /* Page: Report                                                        */
  /* ------------------------------------------------------------------ */

  function initReport() {
    const user = LFH.currentUser();
    const gate = $('#report-gate');
    const layout = $('#report-layout');
    if (!user) {
      if (layout) layout.hidden = true;
      if (gate) {
        gate.hidden = false;
        const link = $('#report-login-link');
        if (link) link.href = 'login.html?next=' + encodeURIComponent('report.html' + location.search);
      }
      return;
    }
    if (gate) gate.hidden = true;
    if (layout) layout.hidden = false;

    const form = $('#report-form');
    if (!form) return;

    const params = new URLSearchParams(location.search);
    const preType = params.get('type') === 'found' ? 'found' : 'lost';
    const radio = form.querySelector('input[name="type"][value="' + preType + '"]');
    if (radio) radio.checked = true;

    const dateInput = $('#happenedOn');
    if (dateInput) dateInput.max = new Date().toISOString().slice(0, 10);

    const categorySelect = $('#category');
    if (categorySelect) {
      categorySelect.innerHTML = '<option value="">Choose a category…</option>'
        + LFH.CATEGORIES.map((c) => '<option value="' + LFH.esc(c.name) + '">' + LFH.esc(c.name) + '</option>').join('');
    }

    /* Image upload with preview + compression */
    let imageData = '';
    const drop = $('#upload-drop');
    const fileInput = $('#photo');
    const preview = $('#upload-preview');
    if (fileInput && drop) {
      fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) return;
        if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
          toast('Please upload a JPG, PNG, WEBP or GIF image.', 'error');
          fileInput.value = '';
          return;
        }
        if (file.size > 4 * 1024 * 1024) {
          toast('Photos must be smaller than 4 MB.', 'error');
          fileInput.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = () => {
          const img = new Image();
          img.onload = () => {
            const maxSide = 1000;
            const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            try { imageData = canvas.toDataURL('image/jpeg', 0.82); }
            catch (e) { imageData = reader.result; }
            if (preview) { preview.src = imageData; preview.hidden = false; }
            drop.classList.add('has-image');
            const copy = $('.upload-copy', drop);
            if (copy) copy.innerHTML = '<strong>' + LFH.esc(file.name) + '</strong><small>Click to choose a different photo</small>';
          };
          img.onerror = () => toast('That image could not be read. Try another file.', 'error');
          img.src = reader.result;
        };
        reader.readAsDataURL(file);
      });
    }

    function setError(field, message) {
      const input = form.querySelector('[name="' + field + '"]');
      const error = form.querySelector('[data-error-for="' + field + '"]');
      if (error) { error.textContent = message || ''; error.hidden = !message; }
      if (input) input.classList.toggle('invalid', !!message);
    }

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = {
        type: (form.querySelector('input[name="type"]:checked') || {}).value === 'found' ? 'found' : 'lost',
        title: form.elements.title.value.trim(),
        category: form.elements.category.value,
        location: form.elements.location.value.trim(),
        happenedOn: form.elements.happenedOn.value,
        description: form.elements.description.value.trim(),
        image: imageData,
      };
      const errors = {};
      if (data.title.length < 4) errors.title = 'Item name must be at least 4 characters.';
      else if (data.title.length > 120) errors.title = 'Item name is too long.';
      if (!data.category) errors.category = 'Please pick a category from the list.';
      if (data.location.length < 3) errors.location = 'Please name the place where it happened.';
      if (data.description.length < 15) errors.description = 'Please describe the item in a little more detail (at least 15 characters).';

      ['title', 'category', 'location', 'description'].forEach((f) => setError(f, errors[f] || ''));
      if (Object.keys(errors).length) {
        toast('Please complete the highlighted fields before submitting.', 'error');
        const first = form.querySelector('.invalid');
        if (first) { first.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' }); first.focus({ preventScroll: true }); }
        return;
      }

      const item = LFH.createItem(data, user.id);
      toast('Thanks! Your report is now live on the campus board.', 'success');
      window.setTimeout(() => go(itemUrl(item)), 500);
    });

    $$('#report-form .input, #report-form .select, #report-form .textarea').forEach((el) => {
      el.addEventListener('input', () => {
        el.classList.remove('invalid');
        const err = form.querySelector('[data-error-for="' + el.name + '"]');
        if (err) err.hidden = true;
      });
      el.addEventListener('change', () => {
        el.classList.remove('invalid');
        const err = form.querySelector('[data-error-for="' + el.name + '"]');
        if (err) err.hidden = true;
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* Page: Login / Signup                                                */
  /* ------------------------------------------------------------------ */

  function initLogin() {
    const user = LFH.currentUser();
    if (user) { go(user.role === 'admin' ? 'admin.html' : safeNext('my-items.html')); return; }

    const form = $('#login-form');
    const alertBox = $('#login-alert');
    const params = new URLSearchParams(location.search);
    if (params.get('reset') === '1') {
      if (alertBox) { alertBox.textContent = 'Password reset is not available in the static demo. Use the demo accounts below.'; alertBox.hidden = false; }
    }

    $$('[data-demo-fill]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const email = btn.dataset.demoFill;
        const pass = btn.dataset.demoPass;
        if (form) {
          form.elements.email.value = email;
          form.elements.password.value = pass;
          form.elements.password.focus();
        }
      });
    });

    if (!form) return;
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const email = form.elements.email.value.trim();
      const password = form.elements.password.value;
      const res = LFH.login(email, password);
      if (!res.ok) {
        if (alertBox) { alertBox.textContent = res.error; alertBox.hidden = false; }
        form.elements.password.classList.add('invalid');
        return;
      }
      if (alertBox) alertBox.hidden = true;
      toast('Welcome back, ' + res.user.name.split(' ')[0] + '!', 'success');
      const fallback = res.user.role === 'admin' ? 'admin.html' : 'my-items.html';
      window.setTimeout(() => go(safeNext(fallback)), 450);
    });
  }

  function initSignup() {
    if (LFH.currentUser()) { go('my-items.html'); return; }
    const form = $('#signup-form');
    const alertBox = $('#signup-alert');
    if (!form) return;

    function setError(field, message) {
      const input = form.querySelector('[name="' + field + '"]');
      const error = form.querySelector('[data-error-for="' + field + '"]');
      if (error) { error.textContent = message || ''; error.hidden = !message; }
      if (input) input.classList.toggle('invalid', !!message);
    }

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const data = {
        name: form.elements.name.value,
        email: form.elements.email.value,
        studentId: form.elements.studentId.value,
        password: form.elements.password.value,
      };
      const confirm = form.elements.confirm.value;
      ['name', 'email', 'studentId', 'password', 'confirm'].forEach((f) => setError(f, ''));
      if (data.password !== confirm) {
        setError('confirm', 'Passwords do not match.');
        form.elements.confirm.focus();
        return;
      }
      const res = LFH.signup(data);
      if (!res.ok) {
        if (res.field) setError(res.field, res.error);
        if (alertBox) { alertBox.textContent = res.error; alertBox.hidden = false; }
        return;
      }
      if (alertBox) alertBox.hidden = true;
      toast('Account created. Welcome to the Hub, ' + res.user.name.split(' ')[0] + '!', 'success');
      window.setTimeout(() => go(safeNext('my-items.html')), 500);
    });

    $$('#signup-form .input').forEach((el) => {
      el.addEventListener('input', () => {
        el.classList.remove('invalid');
        const err = form.querySelector('[data-error-for="' + el.name + '"]');
        if (err) err.hidden = true;
      });
    });
  }

  /* ------------------------------------------------------------------ */
  /* Page: My items                                                      */
  /* ------------------------------------------------------------------ */

  function initMyItems() {
    const user = LFH.currentUser();
    const gate = $('#member-gate');
    const body = $('#member-body');
    if (!user) {
      if (body) body.hidden = true;
      if (gate) gate.hidden = false;
      return;
    }
    if (gate) gate.hidden = true;
    if (body) body.hidden = false;

    const myItems = LFH.getItems().filter((i) => i.ownerId === user.id);
    const myClaims = LFH.claimsByUser(user.id);
    const approved = myClaims.filter((c) => c.status === 'Approved').length;

    const head = $('#dash-profile');
    if (head) {
      head.innerHTML = '<div class="reporter"><span class="avatar">' + LFH.esc(initials(user.name)) + '</span><div><strong>' + LFH.esc(user.name) + '</strong><small>' + LFH.esc(user.email) + (user.studentId ? ' · Student ID: ' + LFH.esc(user.studentId) : '') + '</small></div></div>';
    }

    const strip = $('#dash-stats');
    if (strip) {
      strip.innerHTML = ''
        + '<div class="mini-stat accent"><small>My listings</small><strong>' + myItems.length + '</strong></div>'
        + '<div class="mini-stat"><small>My claims</small><strong>' + myClaims.length + '</strong></div>'
        + '<div class="mini-stat"><small>Approved claims</small><strong>' + approved + '</strong></div>'
        + '<div class="mini-stat"><small>Reunited</small><strong>' + myItems.filter((i) => i.state === 'reunited').length + '</strong></div>';
    }

    const grid = $('#my-items-grid');
    if (grid) {
      grid.innerHTML = myItems.length
        ? myItems.map(itemCard).join('')
        : '<div class="empty-state"><strong>You have not reported anything yet</strong><p>Reporting a lost item takes less than a minute.</p><a class="btn btn-primary" href="report.html">Report your first item <span class="arr">↗</span></a></div>';
      activateReveals(grid);
      initTilt(grid);
    }

    const claimsWrap = $('#my-claims');
    if (claimsWrap) {
      if (!myClaims.length) {
        claimsWrap.innerHTML = '<div class="empty-state"><strong>No claims yet</strong><p>When you claim a found item, it will appear here with its review status.</p><a class="btn btn-outline" href="browse.html">Browse found items <span class="arr">↗</span></a></div>';
      } else {
        claimsWrap.innerHTML = myClaims.map((claim) => {
          const item = LFH.getItem(claim.itemId);
          const badge = claim.status === 'Approved' ? 'badge-approved' : claim.status === 'Rejected' ? 'badge-rejected' : 'badge-pending';
          return '<article class="claim-card ' + claim.status.toLowerCase() + '">'
            + '<div class="claim-top"><h3>' + (item ? '<a href="' + itemUrl(item) + '">' + LFH.esc(item.title) + '</a>' : 'Removed listing') + '</h3><span class="badge ' + badge + '">' + LFH.esc(claim.status) + '</span></div>'
            + '<div class="claim-grid"><span>Submitted: <b>' + LFH.timeAgo(claim.createdAt) + '</b></span>' + (item ? '<span>Location: <b>' + LFH.esc(item.location) + '</b></span>' : '') + '</div>'
            + '<div class="claim-proof">' + LFH.esc(claim.proof) + '</div>'
            + (claim.remark ? '<p class="claim-remark">Admin note: ' + LFH.esc(claim.remark) + '</p>' : '')
            + '</article>';
        }).join('');
      }
    }
  }

  /* ------------------------------------------------------------------ */
  /* Page: Settings                                                      */
  /* ------------------------------------------------------------------ */

  function initSettings() {
    const user = LFH.currentUser();
    const gate = $('#member-gate');
    const body = $('#settings-body');
    if (!user) {
      if (body) body.hidden = true;
      if (gate) gate.hidden = false;
      return;
    }
    if (gate) gate.hidden = true;
    if (body) body.hidden = false;

    const profileForm = $('#profile-form');
    if (profileForm) {
      profileForm.elements.name.value = user.name;
      profileForm.elements.studentId.value = user.studentId || '';
      profileForm.elements.email.value = user.email;
      profileForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const res = LFH.updateProfile(user.id, { name: profileForm.elements.name.value, studentId: profileForm.elements.studentId.value });
        if (!res.ok) { toast(res.error, 'error'); return; }
        toast('Profile updated.', 'success');
        renderAuthNav();
      });
    }

    const passwordForm = $('#password-form');
    if (passwordForm) {
      passwordForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const res = LFH.changePassword(user.id, passwordForm.elements.current.value, passwordForm.elements.next.value);
        if (!res.ok) { toast(res.error, 'error'); return; }
        passwordForm.reset();
        toast('Password changed.', 'success');
      });
    }

    const resetBtn = $('#reset-demo');
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        LFH.reset();
        toast('Demo data reset. Redirecting…', 'info');
        window.setTimeout(() => go('index.html'), 600);
      });
    }
  }

  /* ------------------------------------------------------------------ */
  /* Page: Admin (static demo)                                           */
  /* ------------------------------------------------------------------ */

  function initAdmin() {
    const user = LFH.currentUser();
    const gate = $('#admin-gate');
    const body = $('#admin-body');
    if (!user || user.role !== 'admin') {
      if (body) body.hidden = true;
      if (gate) gate.hidden = false;
      const loginLink = $('#admin-login-link');
      if (loginLink) loginLink.href = 'login.html?next=' + encodeURIComponent('admin.html');
      return;
    }
    if (gate) gate.hidden = true;
    if (body) body.hidden = false;

    let tab = 'claims';
    const tabsWrap = $('#admin-tabs');
    const panel = $('#admin-panel');
    const strip = $('#admin-stats');

    function renderStats() {
      const s = LFH.getStats();
      if (!strip) return;
      strip.innerHTML = ''
        + '<div class="mini-stat accent"><small>Total listings</small><strong>' + s.total + '</strong></div>'
        + '<div class="mini-stat"><small>Pending claims</small><strong>' + s.pendingClaims + '</strong></div>'
        + '<div class="mini-stat"><small>Reunited</small><strong>' + s.reunited + '</strong></div>'
        + '<div class="mini-stat"><small>Members</small><strong>' + s.members + '</strong></div>';
    }

    function renderClaims() {
      const claims = LFH.getClaims();
      if (!claims.length) return '<div class="empty-state"><strong>No claims yet</strong><p>When a member claims a found item, it will show up here for review.</p></div>';
      return claims.map((claim) => {
        const item = LFH.getItem(claim.itemId);
        const member = LFH.userById(claim.userId);
        const badge = claim.status === 'Approved' ? 'badge-approved' : claim.status === 'Rejected' ? 'badge-rejected' : 'badge-pending';
        return '<article class="claim-card ' + claim.status.toLowerCase() + '">'
          + '<div class="claim-top"><h3>' + (item ? '<a href="' + itemUrl(item) + '">' + LFH.esc(item.title) + '</a>' : 'Removed listing') + '</h3><span class="badge ' + badge + '">' + LFH.esc(claim.status) + '</span></div>'
          + '<div class="claim-grid">'
          + '<span>Claimant: <b>' + LFH.esc(member ? member.name : 'Unknown') + '</b></span>'
          + '<span>Student ID: <b>' + LFH.esc(member && member.studentId ? member.studentId : '—') + '</b></span>'
          + '<span>Submitted: <b>' + LFH.timeAgo(claim.createdAt) + '</b></span>'
          + '<span>Listing: <b>' + (item ? LFH.esc(item.location) : '—') + '</b></span>'
          + '</div>'
          + '<div class="claim-proof">' + LFH.esc(claim.proof) + '</div>'
          + (claim.remark ? '<p class="claim-remark">Admin note: ' + LFH.esc(claim.remark) + '</p>' : '')
          + (claim.status === 'Pending'
            ? '<div class="claim-controls"><input class="input" type="text" placeholder="Optional note for the claimant…" data-remark="' + claim.id + '"><button class="btn btn-teal btn-sm" type="button" data-claim-action="Approved" data-claim-id="' + claim.id + '">Approve</button><button class="btn btn-outline btn-sm" type="button" data-claim-action="Rejected" data-claim-id="' + claim.id + '">Reject</button></div>'
            : '')
          + '</article>';
      }).join('');
    }

    function renderListings() {
      const items = LFH.getItems();
      return '<div class="table-wrap"><table><thead><tr><th>Item</th><th>Type</th><th>Category</th><th>Status</th><th>Reported</th><th></th></tr></thead><tbody>'
        + items.map((item) => '<tr>'
          + '<td><strong><a href="' + itemUrl(item) + '">' + LFH.esc(item.title) + '</a></strong><br><small>' + LFH.esc(item.location) + '</small></td>'
          + '<td><span class="badge badge-' + item.type + '">' + (item.type === 'lost' ? 'Lost' : 'Found') + '</span></td>'
          + '<td>' + LFH.esc(item.category) + '</td>'
          + '<td>' + (item.state === 'reunited' ? '<span class="badge badge-reunited">Reunited</span>' : '<span class="badge badge-pending">Open</span>') + '</td>'
          + '<td>' + LFH.timeAgo(item.createdAt) + '</td>'
          + '<td><button class="btn btn-outline btn-sm" type="button" data-toggle-item="' + item.id + '">' + (item.state === 'reunited' ? 'Reopen' : 'Mark reunited') + '</button></td>'
          + '</tr>').join('')
        + '</tbody></table></div>';
    }

    function renderMembers() {
      const members = LFH.load().users;
      return '<div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Student ID</th><th>Role</th><th>Listings</th></tr></thead><tbody>'
        + members.map((u) => '<tr>'
          + '<td><strong>' + LFH.esc(u.name) + '</strong></td>'
          + '<td>' + LFH.esc(u.email) + '</td>'
          + '<td>' + LFH.esc(u.studentId || '—') + '</td>'
          + '<td><span class="badge ' + (u.role === 'admin' ? 'badge-reunited' : 'badge-found') + '">' + (u.role === 'admin' ? 'Admin' : 'Member') + '</span></td>'
          + '<td>' + LFH.getItems().filter((i) => i.ownerId === u.id).length + '</td>'
          + '</tr>').join('')
        + '</tbody></table></div>';
    }

    function render() {
      renderStats();
      $$('.tab-btn', tabsWrap).forEach((b) => b.classList.toggle('is-active', b.dataset.tab === tab));
      if (tab === 'claims') panel.innerHTML = renderClaims();
      else if (tab === 'listings') panel.innerHTML = renderListings();
      else panel.innerHTML = renderMembers();
      if (tabsWrap) tabsWrap.classList.toggle('claims-tab', tab === 'claims');
      initTilt(panel);
    }

    if (tabsWrap) {
      tabsWrap.addEventListener('click', (event) => {
        const btn = event.target.closest('.tab-btn');
        if (!btn) return;
        tab = btn.dataset.tab;
        render();
      });
    }

    if (panel) {
      panel.addEventListener('click', (event) => {
        const claimBtn = event.target.closest('[data-claim-action]');
        if (claimBtn) {
          const id = Number(claimBtn.dataset.claimId);
          const action = claimBtn.dataset.claimAction;
          const remarkInput = panel.querySelector('[data-remark="' + id + '"]');
          LFH.setClaimStatus(id, action, remarkInput ? remarkInput.value : '');
          toast('Claim ' + action.toLowerCase() + '.', 'success');
          render();
          return;
        }
        const itemBtn = event.target.closest('[data-toggle-item]');
        if (itemBtn) {
          const item = LFH.getItem(Number(itemBtn.dataset.toggleItem));
          if (item) {
            LFH.updateItemState(item.id, item.state === 'reunited' ? 'open' : 'reunited');
            toast('Listing updated.', 'success');
            render();
          }
        }
      });
    }

    render();
  }

  /* ------------------------------------------------------------------ */
  /* Boot                                                                */
  /* ------------------------------------------------------------------ */

  document.addEventListener('DOMContentLoaded', () => {
    initShell();
    const page = document.body.dataset.page || '';
    switch (page) {
      case 'home': initIntro(); initHome(); break;
      case 'browse': initBrowse(); break;
      case 'item': initItem(); break;
      case 'report': initReport(); break;
      case 'login': initLogin(); break;
      case 'signup': initSignup(); break;
      case 'my': initMyItems(); break;
      case 'settings': initSettings(); break;
      case 'admin': initAdmin(); break;
      default: break;
    }
  });
})();
