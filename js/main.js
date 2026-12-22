/* =====================================================
   Ihsan Solo Ads - Main JavaScript
   ===================================================== */

(function () {
  'use strict';

  /* -------- Header scroll effect -------- */
  const header = document.querySelector('.header');
  if (header) {
    const onScroll = () => {
      if (window.scrollY > 30) header.classList.add('scrolled');
      else header.classList.remove('scrolled');
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* -------- Mobile menu toggle -------- */
  const menuToggle = document.querySelector('.menu-toggle');
  const navMenu = document.querySelector('.nav-menu');
  if (menuToggle && navMenu) {
    menuToggle.addEventListener('click', () => {
      menuToggle.classList.toggle('active');
      navMenu.classList.toggle('active');
      document.body.style.overflow = navMenu.classList.contains('active') ? 'hidden' : '';
    });

    document.querySelectorAll('.nav-link').forEach((l) => {
      l.addEventListener('click', () => {
        menuToggle.classList.remove('active');
        navMenu.classList.remove('active');
        document.body.style.overflow = '';
      });
    });
  }

  /* -------- FAQ accordion -------- */
  document.querySelectorAll('.faq-item').forEach((item) => {
    const q = item.querySelector('.faq-question');
    if (q) {
      q.addEventListener('click', () => {
        const wasOpen = item.classList.contains('open');
        document.querySelectorAll('.faq-item').forEach((el) => el.classList.remove('open'));
        if (!wasOpen) item.classList.add('open');
      });
    }
  });

  /* -------- Reveal on scroll -------- */
  const reveal = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && reveal.length) {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -60px 0px' }
    );
    reveal.forEach((el) => io.observe(el));
  } else {
    reveal.forEach((el) => el.classList.add('visible'));
  }

  /* -------- Animated stat counters -------- */
  const counters = document.querySelectorAll('[data-count]');
  if ('IntersectionObserver' in window && counters.length) {
    const animate = (el) => {
      const target = parseFloat(el.dataset.count);
      const decimals = (el.dataset.count.split('.')[1] || '').length;
      const suffix = el.dataset.suffix || '';
      const prefix = el.dataset.prefix || '';
      const duration = 1600;
      const start = performance.now();
      const tick = (now) => {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        const value = (target * eased).toFixed(decimals);
        el.textContent = `${prefix}${Number(value).toLocaleString(undefined, {
          minimumFractionDigits: decimals,
          maximumFractionDigits: decimals,
        })}${suffix}`;
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };

    const cIo = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            animate(entry.target);
            cIo.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.5 }
    );
    counters.forEach((c) => cIo.observe(c));
  }

  /* -------- Smooth anchor scroll offset -------- */
  document.querySelectorAll('a[href^="#"]').forEach((a) => {
    a.addEventListener('click', (e) => {
      const id = a.getAttribute('href');
      if (id.length > 1) {
        const t = document.querySelector(id);
        if (t) {
          e.preventDefault();
          const offset = (header ? header.offsetHeight : 0) + 12;
          window.scrollTo({
            top: t.getBoundingClientRect().top + window.scrollY - offset,
            behavior: 'smooth',
          });
        }
      }
    });
  });

  /* -------- Contact form: show success banner after FormSubmit redirect -------- */
  const sentBanner = document.querySelector('#message-sent');
  if (sentBanner && window.location.hash === '#message-sent') {
    sentBanner.classList.add('is-visible');
    sentBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  /* -------- Year auto-update in footer -------- */
  document.querySelectorAll('[data-year]').forEach((el) => {
    el.textContent = new Date().getFullYear();
  });
})();

/* -------- Live chat (tawk.to) --------
   Loaded after the first scroll, tap, key press or pointer move (or after 8 s), so it does not slow the first paint.
   Sits bottom right; on phones it is raised above the order bar.
   tawk.to puts its box on top of everything. While the chat is closed the box is lowered under the menu,
   the order sheet and the pop-up; while the chat is open it goes back on top. */
(function () {
  'use strict';
  if (window.__chat) return; window.__chat = 1;
  var api = window.Tawk_API = window.Tawk_API || {};
  api.customStyle = {
    visibility: {
      desktop: { position: 'br', xOffset: 20, yOffset: 20 },
      mobile: { position: 'br', xOffset: 12, yOffset: 86 }
    }
  };
  function level(open) {
    var m = document.getElementById('min-widget');
    var box = m && m.parentNode;
    if (box && box !== document.body) box.style.setProperty('z-index', open ? '2000000000' : '890', 'important');
  }
  api.onLoad = function () { level(typeof api.isChatMaximized === 'function' && api.isChatMaximized()); };
  api.onChatMaximized = function () { level(true); };
  api.onChatMinimized = function () { level(false); };
  var events = ['scroll', 'pointerdown', 'pointermove', 'touchstart', 'keydown'];
  var opts = { passive: true };
  var loaded = false;
  function load() {
    if (loaded) return; loaded = true;
    events.forEach(function (e) { window.removeEventListener(e, load, opts); });
    window.Tawk_LoadStart = new Date();
    var s = document.createElement('script');
    s.async = true;
    s.src = 'https://embed.tawk.to/61fb6b239bd1f31184dab0fe/1fqv1l1gg';
    s.charset = 'UTF-8';
    s.setAttribute('crossorigin', '*');
    document.head.appendChild(s);
  }
  events.forEach(function (e) { window.addEventListener(e, load, opts); });
  setTimeout(load, 8000);
})();
