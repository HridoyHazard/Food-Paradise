</main>

<footer class="site-footer">
  <div class="container site-footer__grid">
    <div class="site-footer__brand">
      <a href="<?= url('index.php') ?>" class="brand brand--light">
        <img src="<?= url('img/logo-mark.png') ?>" alt="" class="brand__logo" width="120" height="54" loading="lazy" decoding="async">
        <span class="brand__name">Food<em>Paradise</em></span>
      </a>
      <p>Recipes, articles and food culture from around the world — helping you cook delicious meals with less stress and more joy.</p>
      <?php if (SOCIAL_LINKS): ?>
        <div class="social-links">
          <?php foreach (SOCIAL_LINKS as $icon => $social): ?>
            <?php $socialUrl = safe_url($social['url'] ?? ''); ?>
            <?php if ($socialUrl !== ''): ?>
              <a href="<?= e($socialUrl) ?>" aria-label="<?= e($social['label'] ?? 'Social profile') ?>" target="_blank" rel="noopener noreferrer">
                <i class="<?= e($icon) ?>" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <nav class="site-footer__col" aria-label="Explore">
      <h3>Explore</h3>
      <a href="<?= url('index.php') ?>#home">Home</a>
      <a href="<?= url('recipes.php') ?>">All Recipes</a>
      <a href="<?= url('gallery.php') ?>">Food Gallery</a>
      <a href="<?= url('services.php') ?>">Services &amp; Booking</a>
      <a href="<?= url('index.php') ?>#about">About Us</a>
      <a href="<?= url('index.php') ?>#contact">Contact</a>
    </nav>

    <nav class="site-footer__col" aria-label="Categories">
      <h3>Categories</h3>
      <?php foreach (array_slice(CATEGORIES, 0, 6) as $cat): ?>
        <a href="<?= url('recipes.php?category=' . urlencode($cat)) ?>"><?= e($cat) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="site-footer__col">
      <h3>Contact</h3>
      <p><i class="fa-solid fa-phone"></i> <a href="tel:+880099999999">+880 099 999 999</a></p>
      <p><i class="fa-solid fa-envelope"></i> <a href="mailto:paradisefood@gmail.com">paradisefood@gmail.com</a></p>
      <p><i class="fa-solid fa-location-dot"></i> Sylhet, Bangladesh</p>
    </div>
  </div>

  <div class="site-footer__bottom">
    <div class="container">
      <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</p>
    </div>
  </div>
</footer>

<button class="to-top" id="toTop" type="button" aria-label="Back to top"><i class="fa-solid fa-chevron-up"></i></button>

<script src="<?= e(asset_url('js/main.js')) ?>" defer></script>
</body>
</html>
