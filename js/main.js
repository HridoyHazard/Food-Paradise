/* Food Paradise — public site behaviour (vanilla JS, no dependencies) */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var baseUrl = (document.body && document.body.getAttribute('data-base-url')) || '';

  /* ---------- Sticky header shadow + back-to-top (rAF throttled) ---------- */
  var header = document.getElementById('siteHeader');
  var toTop = document.getElementById('toTop');
  var scrollTicking = false;
  function updateScrollUI() {
    var y = window.scrollY || 0;
    if (header) header.classList.toggle('is-scrolled', y > 10);
    if (toTop) toTop.classList.toggle('is-visible', y > 500);
  }
  function onScroll() {
    if (scrollTicking) return;
    scrollTicking = true;
    window.requestAnimationFrame(function () {
      scrollTicking = false;
      updateScrollUI();
    });
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  updateScrollUI();
  if (toTop) {
    toTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });
  }

  /* ---------- Mobile nav ---------- */
  var navToggle = document.getElementById('navToggle');
  var nav = document.getElementById('siteNav');
  if (navToggle && nav) {
    var setNavOpen = function (open) {
      nav.classList.toggle('is-open', open);
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      navToggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
      document.body.classList.toggle('nav-open', open);
    };
    navToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      setNavOpen(!nav.classList.contains('is-open'));
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) setNavOpen(false);
    });
    document.addEventListener('click', function (e) {
      if (nav.classList.contains('is-open') && !nav.contains(e.target) && !navToggle.contains(e.target)) {
        setNavOpen(false);
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        setNavOpen(false);
        navToggle.focus();
      }
    });
  }

  /* ---------- User account dropdown ---------- */
  document.querySelectorAll('.dropdown').forEach(function (dd) {
    var toggle = dd.querySelector('.dropdown__toggle');
    var menu = dd.querySelector('.dropdown__menu');
    if (!toggle || !menu) return;
    var setOpen = function (open) {
      dd.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      setOpen(!dd.classList.contains('is-open'));
    });
    document.addEventListener('click', function (e) {
      if (!dd.contains(e.target)) setOpen(false);
    });
    dd.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        setOpen(false);
        toggle.focus();
      }
    });
    dd.addEventListener('focusout', function (e) {
      if (!dd.contains(e.relatedTarget)) setOpen(false);
    });
  });

  /* ---------- Dismissible alerts ---------- */
  document.addEventListener('click', function (e) {
    if (e.target.classList && e.target.classList.contains('alert__close')) {
      var alert = e.target.closest('.alert');
      if (alert) {
        alert.classList.add('is-hiding');
        setTimeout(function () { alert.remove(); }, 250);
      }
    }
  });

  /* Success alerts fade away on their own so they don't cover content */
  document.querySelectorAll('.alert--success').forEach(function (alert) {
    setTimeout(function () {
      if (!alert.isConnected) return;
      alert.classList.add('is-hiding');
      setTimeout(function () { alert.remove(); }, 320);
    }, 6000);
  });

  /* ---------- Hero video: load only on larger screens without reduced motion ---------- */
  var heroVideo = document.querySelector('.hero__video[data-src]');
  if (heroVideo) {
    var conn = navigator.connection || {};
    var slowConnection = /(^|-)2g$|3g/.test(conn.effectiveType || '');
    var fastEnough = !conn.effectiveType || conn.effectiveType === '4g';
    var enoughMemory = !navigator.deviceMemory || navigator.deviceMemory >= 4;
    var allowVideo = !reduceMotion && !conn.saveData && !slowConnection && fastEnough
      && enoughMemory && window.innerWidth >= 1024;
    if (allowVideo) {
      var loadVideo = function () {
        if (!heroVideo.getAttribute('src')) {
          heroVideo.setAttribute('src', heroVideo.getAttribute('data-src'));
          heroVideo.load();
          var playPromise = heroVideo.play();
          if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(function () { /* autoplay blocked — poster remains */ });
          }
        }
      };
      if ('requestIdleCallback' in window) {
        window.requestIdleCallback(loadVideo, { timeout: 1500 });
      } else {
        setTimeout(loadVideo, 300);
      }
    }
  }

  /* ---------- Reveal on scroll (replaces AOS dependency) ---------- */
  var revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length && !reduceMotion) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-revealed');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealEls.forEach(function (el) { io.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('is-revealed'); });
  }

  /* ---------- Gallery lightbox ---------- */
  var lightboxOpener = null;
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('.gallery-item');
    if (opener) {
      e.preventDefault();
      var img = opener.querySelector('img');
      var tag = opener.querySelector('.gallery-item__tag');
      if (img) {
        lightboxOpener = opener;
        // Use the original file in the lightbox; cards already use srcset for bandwidth.
        openLightbox(img.getAttribute('src'), img.getAttribute('alt') || (tag ? tag.textContent : ''));
      }
    }
    if (e.target.closest('.lightbox__close')) {
      closeLightbox();
    }
  });

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function openLightbox(src, caption) {
    var existing = document.querySelector('.lightbox');
    if (existing) existing.remove();

    var lb = document.createElement('div');
    lb.className = 'lightbox';
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-modal', 'true');
    lb.setAttribute('aria-label', caption || 'Image preview');
    lb.innerHTML =
      '<button type="button" class="lightbox__close" aria-label="Close preview"><i class="fa-solid fa-xmark"></i></button>' +
      '<figure class="lightbox__figure">' +
      '<img src="' + escapeHtml(src) + '" alt="' + escapeHtml(caption) + '">' +
      (caption ? '<figcaption class="lightbox__caption">' + escapeHtml(caption) + '</figcaption>' : '') +
      '</figure>';
    document.body.appendChild(lb);
    document.body.classList.add('lightbox-open');
    lb.querySelector('.lightbox__close').focus();

    lb.addEventListener('click', function (e) {
      if (e.target === lb) closeLightbox();
    });
    document.addEventListener('keydown', lightboxKeydown);
  }

  function lightboxKeydown(e) {
    if (e.key === 'Escape') {
      closeLightbox();
      return;
    }
    if (e.key === 'Tab') {
      var lb = document.querySelector('.lightbox');
      if (!lb) return;
      var focusables = lb.querySelectorAll('button, a[href], [tabindex]:not([tabindex="-1"])');
      if (!focusables.length) return;
      var first = focusables[0];
      var last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  }

  function closeLightbox() {
    var lb = document.querySelector('.lightbox');
    if (lb) lb.remove();
    document.body.classList.remove('lightbox-open');
    document.removeEventListener('keydown', lightboxKeydown);
    if (lightboxOpener && typeof lightboxOpener.focus === 'function') {
      lightboxOpener.focus();
    }
    lightboxOpener = null;
  }

  /* ---------- Recipe like button (AJAX toggle) ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.like-btn');
    if (!btn || btn.disabled) return;
    e.preventDefault();

    var recipeId = btn.getAttribute('data-recipe');
    var body = new URLSearchParams();
    body.append('recipe_id', recipeId);
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    btn.disabled = true;

    fetch(baseUrl + '/like.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-Requested-With': 'fetch',
        'X-CSRF-Token': csrfToken || ''
      },
      body: body.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.ok) {
          btn.classList.toggle('is-liked', data.liked);
          btn.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
          var icon = btn.querySelector('i');
          if (icon) icon.className = data.liked ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
          var count = btn.querySelector('.like-btn__count');
          if (count) count.textContent = data.likes > 0 ? data.likes.toLocaleString() : '';
          var label = btn.querySelector('.like-btn__label');
          if (label) label.textContent = data.liked ? 'Loved' : 'Love this';
          var aria = btn.getAttribute('aria-label');
          if (aria) {
            btn.setAttribute('aria-label', data.liked
              ? aria.replace(/^Like /, 'Unlike ')
              : aria.replace(/^Unlike /, 'Like '));
          }
        } else if (data.login) {
          window.location.href = baseUrl + '/sign.php?next=' +
            encodeURIComponent(window.location.pathname + window.location.search);
        }
      })
      .catch(function () {
        btn.classList.add('is-error');
        setTimeout(function () { btn.classList.remove('is-error'); }, 1500);
      })
      .finally(function () { btn.disabled = false; });
  });

  /* ---------- Auto-submit filter selects (sorting) ---------- */
  document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
    select.addEventListener('change', function () {
      if (select.form) select.form.submit();
    });
  });

  /* ---------- Password confirmation validation ---------- */
  document.querySelectorAll('form').forEach(function (form) {
    var np = form.querySelector('input[name="new_password"]');
    var cp = form.querySelector('input[name="confirm_password"]');
    if (!np || !cp) return;
    var check = function () {
      cp.setCustomValidity(cp.value && np.value !== cp.value ? 'The new password and its confirmation do not match.' : '');
    };
    np.addEventListener('input', check);
    cp.addEventListener('input', check);
  });

  /* ---------- Delete / cancel confirmations ---------- */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  /* ---------- Prevent accidental double submits ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !form || form.method.toLowerCase() !== 'post') return;
    var submit = form.querySelector('button[type="submit"]');
    if (!submit) return;
    setTimeout(function () {
      if (!submit.disabled) {
        submit.disabled = true;
        submit.classList.add('is-loading');
      }
    }, 0);
  });
})();
