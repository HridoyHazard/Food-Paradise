/* Food Paradise — public site behaviour (vanilla JS, no dependencies) */
(function () {
  'use strict';

  /* ---------- Sticky header shadow + back-to-top ---------- */
  var header = document.getElementById('siteHeader');
  var toTop = document.getElementById('toTop');
  function onScroll() {
    var y = window.scrollY || 0;
    if (header) header.classList.toggle('is-scrolled', y > 10);
    if (toTop) toTop.classList.toggle('is-visible', y > 500);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  if (toTop) {
    toTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ---------- Mobile nav ---------- */
  var navToggle = document.getElementById('navToggle');
  var nav = document.getElementById('siteNav');
  if (navToggle && nav) {
    navToggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') {
        nav.classList.remove('is-open');
        navToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* ---------- Dismissible alerts ---------- */
  document.addEventListener('click', function (e) {
    if (e.target.classList && e.target.classList.contains('alert__close')) {
      var alert = e.target.closest('.alert');
      if (alert) {
        alert.style.opacity = '0';
        setTimeout(function () { alert.remove(); }, 250);
      }
    }
  });

  /* Success alerts fade away on their own so they don't cover content */
  document.querySelectorAll('.alert--success').forEach(function (alert) {
    setTimeout(function () {
      if (!alert.isConnected) return;
      alert.style.transition = 'opacity .3s ease';
      alert.style.opacity = '0';
      setTimeout(function () { alert.remove(); }, 320);
    }, 6000);
  });

  /* ---------- Reveal on scroll (replaces AOS dependency) ---------- */
  var revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length) {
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
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('.gallery-item');
    if (opener) {
      e.preventDefault();
      var img = opener.querySelector('img');
      var tag = opener.querySelector('.gallery-item__tag');
      if (img) openLightbox(img.getAttribute('src'), img.getAttribute('alt') || (tag ? tag.textContent : ''));
    }
    if (e.target.closest('.lightbox__close')) {
      closeLightbox();
    }
  });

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
      '<img src="' + src.replace(/"/g, '&quot;') + '" alt="' + String(caption || '').replace(/</g, '&lt;').replace(/"/g, '&quot;') + '">' +
      (caption ? '<figcaption class="lightbox__caption">' + String(caption).replace(/</g, '&lt;') + '</figcaption>' : '') +
      '</figure>';
    document.body.appendChild(lb);
    document.body.style.overflow = 'hidden';
    lb.querySelector('.lightbox__close').focus();

    lb.addEventListener('click', function (e) {
      if (e.target === lb) closeLightbox();
    });
    document.addEventListener('keydown', escClose);
  }

  function escClose(e) {
    if (e.key === 'Escape') closeLightbox();
  }

  function closeLightbox() {
    var lb = document.querySelector('.lightbox');
    if (lb) lb.remove();
    document.body.style.overflow = '';
    document.removeEventListener('keydown', escClose);
  }

  /* ---------- Recipe like button (AJAX toggle) ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.like-btn');
    if (!btn) return;
    e.preventDefault();

    var recipeId = btn.getAttribute('data-recipe');
    var body = new URLSearchParams();
    body.append('recipe_id', recipeId);

    fetch(FP_BASE_URL + '/like.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'fetch' },
      body: body.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.ok) {
          btn.classList.toggle('is-liked', data.liked);
          btn.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
          var icon = btn.querySelector('i');
          if (icon) icon.className = data.liked ? 'fas fa-heart' : 'far fa-heart';
          var count = btn.querySelector('.like-btn__count');
          if (count) count.textContent = data.likes > 0 ? data.likes.toLocaleString() : '';
        } else if (data.login) {
          window.location.href = FP_BASE_URL + '/sign.php';
        }
      })
      .catch(function () { /* silent — user can retry */ });
  });

  /* ---------- Delete / cancel confirmations ---------- */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  /* ---------- Dropdown: tap support on touch devices ---------- */
  document.querySelectorAll('.dropdown__toggle').forEach(function (toggle) {
    toggle.addEventListener('click', function (e) {
      var dd = e.target.closest('.dropdown');
      if (!dd) return;
      var menu = dd.querySelector('.dropdown__menu');
      if (menu && getComputedStyle(menu).visibility === 'hidden') {
        e.preventDefault();
        menu.style.visibility = 'visible';
        menu.style.opacity = '1';
        menu.style.transform = 'none';
        setTimeout(function () { menu.style.cssText = ''; }, 2500);
      }
    });
  });
})();
