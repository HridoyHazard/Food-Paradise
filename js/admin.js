/* Food Paradise — admin dashboard behaviour (no dependencies). */
(function () {
  'use strict';

  /* ---------- Off-canvas sidebar (tablet / mobile) ---------- */
  var toggle = document.getElementById('adminMenuToggle');
  var sidebar = document.getElementById('adminSidebar');
  var closeBtn = document.getElementById('adminSidebarClose');
  var overlay = document.getElementById('adminOverlay');

  if (toggle && sidebar) {
    var setOpen = function (open) {
      sidebar.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
      if (overlay) {
        overlay.classList.toggle('is-visible', open);
        overlay.tabIndex = open ? 0 : -1;
      }
      document.body.classList.toggle('admin-nav-open', open);
      if (open) {
        var firstLink = sidebar.querySelector('.admin-nav a');
        if (firstLink) firstLink.focus({ preventScroll: true });
      }
    };

    toggle.addEventListener('click', function () {
      setOpen(!sidebar.classList.contains('is-open'));
    });
    if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); toggle.focus(); });
    if (overlay) overlay.addEventListener('click', function () { setOpen(false); toggle.focus(); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
        setOpen(false);
        toggle.focus();
      }
    });
    sidebar.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        if (sidebar.classList.contains('is-open')) setOpen(false);
      });
    });
  }

  /* ---------- Dismissible alerts ---------- */
  document.addEventListener('click', function (e) {
    if (e.target.classList && e.target.classList.contains('alert__close')) {
      var alert = e.target.closest('.alert');
      if (alert) alert.remove();
    }
  });

  document.querySelectorAll('.alert--success').forEach(function (alert) {
    setTimeout(function () {
      if (!alert.isConnected) return;
      alert.classList.add('is-hiding');
      setTimeout(function () { alert.remove(); }, 320);
    }, 6000);
  });

  /* ---------- Destructive action confirmations ---------- */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  /* ---------- Keyboard-scrollable data tables on narrow screens ---------- */
  var tableWraps = Array.prototype.slice.call(document.querySelectorAll('.admin-table-wrap'));
  var updateTableRegions = function () {
    tableWraps.forEach(function (wrap) {
      var scrollable = wrap.scrollWidth > wrap.clientWidth + 1;
      wrap.classList.toggle('is-scrollable', scrollable);
      if (scrollable) {
        wrap.tabIndex = 0;
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('aria-label', 'Scrollable data table');
      } else {
        wrap.removeAttribute('tabindex');
        wrap.removeAttribute('role');
        wrap.removeAttribute('aria-label');
      }
    });
  };
  if (tableWraps.length) {
    updateTableRegions();
    window.addEventListener('load', updateTableRegions, { once: true });
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(updateTableRegions);
    }
    var resizeTicking = false;
    window.addEventListener('resize', function () {
      if (resizeTicking) return;
      resizeTicking = true;
      window.requestAnimationFrame(function () {
        resizeTicking = false;
        updateTableRegions();
      });
    }, { passive: true });
  }

  /* ---------- Live preview for image uploads ---------- */
  document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var target = document.getElementById(input.getAttribute('data-preview'));
      var file = input.files && input.files[0];
      if (!target || !file || !/^image\//.test(file.type)) return;
      var reader = new FileReader();
      reader.onload = function (ev) {
        target.innerHTML = '';
        var img = document.createElement('img');
        img.src = ev.target.result;
        img.alt = 'Selected photo preview';
        target.appendChild(img);
      };
      reader.readAsDataURL(file);
    });
  });

  /* ---------- Prevent accidental double submits ---------- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || form.method.toLowerCase() !== 'post') return;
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
