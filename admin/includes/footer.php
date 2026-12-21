    </main>
  </div>
</div>

<script>
  (function () {
    var t = document.getElementById('adminMenuToggle');
    var s = document.getElementById('adminSidebar');
    var c = document.getElementById('adminSidebarClose');
    if (t && s) {
      var setOpen = function (open) {
        s.classList.toggle('is-open', open);
        t.setAttribute('aria-expanded', open ? 'true' : 'false');
      };
      t.addEventListener('click', function () {
        setOpen(!s.classList.contains('is-open'));
      });
      if (c) c.addEventListener('click', function () { setOpen(false); });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setOpen(false);
      });
      document.addEventListener('click', function (e) {
        if (s.classList.contains('is-open') && !s.contains(e.target) && !t.contains(e.target)) setOpen(false);
      });
    }
    // Dismissible alerts
    document.addEventListener('click', function (e) {
      if (e.target.classList && e.target.classList.contains('alert__close')) {
        var a = e.target.closest('.alert');
        if (a) a.remove();
      }
    });
    // Success alerts fade away on their own
    document.querySelectorAll('.alert--success').forEach(function (a) {
      setTimeout(function () {
        if (!a.isConnected) return;
        a.style.transition = 'opacity .3s ease';
        a.style.opacity = '0';
        setTimeout(function () { a.remove(); }, 320);
      }, 6000);
    });
    // Delete confirmations
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
      });
    });
    // Live preview for image uploads (e.g. service photos)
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
  })();
</script>
</body>
</html>
