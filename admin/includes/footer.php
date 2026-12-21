    </main>
  </div>
</div>

<script>
  (function () {
    var t = document.getElementById('adminMenuToggle');
    var s = document.getElementById('adminSidebar');
    if (t && s) {
      t.addEventListener('click', function () {
        var open = s.classList.toggle('is-open');
        t.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }
    // Dismissible alerts
    document.addEventListener('click', function (e) {
      if (e.target.classList && e.target.classList.contains('alert__close')) {
        var a = e.target.closest('.alert');
        if (a) a.remove();
      }
    });
    // Delete confirmations
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
      });
    });
  })();
</script>
</body>
</html>
