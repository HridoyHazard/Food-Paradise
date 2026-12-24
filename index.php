<?php
require __DIR__ . '/includes/bootstrap.php';

// Homepage content from the database (guard: not-yet-migrated installs).
$ready = content_tables_ready();
$featured = $ready ? db_all(
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
     FROM recipes r
     ORDER BY likes DESC, r.views DESC, r.created_at DESC
     LIMIT 6'
) : [];
$myLikes = [];
if ($featured && ($user = current_user())) {
    $ids = array_map('intval', array_column($featured, 'id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $myLikes = array_map('intval', array_column(
        db_all(
            "SELECT recipe_id FROM recipe_likes WHERE user_id = ? AND recipe_id IN ($placeholders)",
            array_merge([$user['id']], $ids)
        ),
        'recipe_id'
    ));
}

$statRow = $ready ? db_one(
    'SELECT (SELECT COUNT(*) FROM recipes) AS recipes, (SELECT COUNT(*) FROM users) AS foodies'
) : null;
$stats = [
    'recipes'    => (int) ($statRow['recipes'] ?? 0),
    'categories' => count(CATEGORIES),
    'foodies'    => (int) ($statRow['foodies'] ?? 0),
];
$contactOld = form_stash_get('contact');

$pageTitle = 'Home';
$activeNav = 'home';
$preloadImage = 'img/p2.jpg';
$preloadSizes = '100vw';
require __DIR__ . '/includes/header.php';
?>

<!-- ============ Hero ============ -->
<section class="hero" id="home">
  <video class="hero__video" muted loop playsinline preload="none"
         poster="<?= e(optimized_static_image('img/p2.jpg', 960)) ?>" data-src="<?= url('img/v1.mp4') ?>"
         aria-hidden="true" tabindex="-1"></video>
  <div class="hero__content">
    <span class="eyebrow">Cook &middot; Taste &middot; Share</span>
    <h1 class="hero__title">Welcome to Food Paradise</h1>
    <p class="hero__text">A complete food destination — recipes, articles, reviews and video tutorials from
      different cultures and categories, all in one place.</p>
    <div class="hero__cta">
      <a class="btn btn--primary" href="<?= url('recipes.php') ?>">Browse Recipes <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
      <a class="btn btn--light" href="<?= url('gallery.php') ?>">Explore Gallery</a>
    </div>
    <div class="hero__stats">
      <div class="hero__stat"><b><?= number_format($stats['recipes']) ?>+</b><span>Recipes</span></div>
      <div class="hero__stat"><b><?= $stats['categories'] ?></b><span>Categories</span></div>
      <div class="hero__stat"><b><?= number_format($stats['foodies']) ?>+</b><span>Foodies</span></div>
    </div>
  </div>
</section>

<!-- ============ Featured recipes ============ -->
<section id="recipe">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Hand-picked for you</span>
      <h2>Featured Recipes</h2>
      <p>Fresh from our kitchen — the dishes our community loves most.</p>
    </div>

    <div class="card-grid">
      <?php foreach ($featured as $cardIndex => $recipe): ?>
        <?php $liked = in_array((int) $recipe['id'], $myLikes, true); $eager = $cardIndex < 3; include __DIR__ . '/includes/recipe-card.php'; ?>
      <?php endforeach; ?>
      <?php if (!$featured): ?>
        <div class="empty-state grid-full">
          <i class="fa-solid fa-utensils"></i>
          <p>No recipes yet. An administrator can add them from the dashboard.</p>
        </div>
      <?php endif; ?>
    </div>

    <div class="section-cta reveal">
      <a class="btn btn--ghost" href="<?= url('recipes.php') ?>">View All Recipes <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
  </div>
</section>

<!-- ============ Categories ============ -->
<section class="section-alt" id="categories">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Find your craving</span>
      <h2>Browse by Category</h2>
    </div>
    <div class="pill-row reveal">
      <?php foreach (CATEGORIES as $cat): ?>
        <a class="pill" href="<?= url('recipes.php?category=' . urlencode($cat)) ?>"><?= e($cat) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ About ============ -->
<section id="about">
  <div class="container">
    <div class="split">
      <div class="split__image reveal">
        <img src="<?= e(image_url('img/mmmmm.jpg')) ?>"<?= image_srcset('img/mmmmm.jpg') ?>
             sizes="(max-width: 991px) 92vw, 520px" alt="The Food Paradise team enjoying a meal"
             width="712" height="670" loading="lazy" decoding="async">
      </div>
      <div class="reveal">
        <span class="eyebrow">Our story</span>
        <h2>About Us</h2>
        <p>We are two undergrad students majoring in Computer Science and Engineering who share a love for food.
          We hang out at restaurants around town, explore different cuisines, and talk about food for hours.</p>
        <p>Our reviews started as notes for fellow foodies, but they grew — restaurant owners invited us to try
          their menus, and friends urged us to keep a permanent collection. When our Web Programming course asked
          us to build a website about something we love, the choice was obvious. Food Paradise is the result:
          a place to learn, cook and share.</p>
        <a class="btn btn--primary" href="<?= url('recipes.php') ?>">Start Cooking</a>
      </div>
    </div>
  </div>
</section>

<!-- ============ Services ============ -->
<section class="section-alt" id="services">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">What we offer</span>
      <h2>Our Services</h2>
    </div>
    <div class="service-grid">
      <a class="service-card reveal" href="<?= url('services.php') ?>"><img src="<?= url('img/icon/chef.svg') ?>" alt="" width="56" height="56" loading="lazy">
        <h3>Recipes</h3>
        <p>Recipes and cooking advice for everyone — helping you cook delicious meals with less stress and more joy.</p>
        <span class="service-card__link">Explore service <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
      </a>
      <a class="service-card reveal" href="<?= url('services.php') ?>"><img src="<?= url('img/icon/articles.svg') ?>" alt="" width="56" height="56" loading="lazy">
        <h3>Articles</h3>
        <p>Deep-dive articles behind every recipe. Learn the basic skills of cooking and level up your kitchen game.</p>
        <span class="service-card__link">Explore service <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
      </a>
      <a class="service-card reveal" href="<?= url('services.php') ?>"><img src="<?= url('img/icon/review.svg') ?>" alt="" width="56" height="56" loading="lazy">
        <h3>Reviews</h3>
        <p>Honest food reviews of the best restaurants — we never forget to write one, especially when it's deserved.</p>
        <span class="service-card__link">Explore service <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
      </a>
      <a class="service-card reveal" href="<?= url('services.php') ?>"><img src="<?= url('img/icon/quality.svg') ?>" alt="" width="56" height="56" loading="lazy">
        <h3>Premium Membership</h3>
        <p>Live cooking courses with our premium membership. Learn to cook step-by-step with a chef in real time.</p>
        <span class="service-card__link">Explore service <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
      </a>
      <a class="service-card reveal" href="<?= url('services.php') ?>"><img src="<?= url('img/icon/camera.svg') ?>" alt="" width="56" height="56" loading="lazy">
        <h3>Food Photography</h3>
        <p>Professional food photography for restaurants — your featured dishes, highlighted in our gallery.</p>
        <span class="service-card__link">Explore service <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
      </a>
      <a class="service-card reveal" href="<?= url('services.php') ?>"><img src="<?= url('img/icon/earphones.svg') ?>" alt="" width="56" height="56" loading="lazy">
        <h3>24&times;7 Support</h3>
        <p>The best support for our valued users — help and answers to your questions, any time of day.</p>
        <span class="service-card__link">Explore service <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
      </a>
    </div>
    <div class="section-cta reveal">
      <a class="btn btn--primary" href="<?= url('services.php') ?>">Explore &amp; Book Services <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
  </div>
</section>

<!-- ============ Contact ============ -->
<section id="contact">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Say hello</span>
      <h2>Contact Us</h2>
      <p>Questions, feedback or a restaurant you'd like reviewed — we'd love to hear from you.</p>
    </div>

    <div class="contact-grid reveal">
      <div class="contact-info">
        <h2>Get in touch</h2>
        <p>We usually reply within a day.</p>
        <p><i class="fa-solid fa-phone" aria-hidden="true"></i> <a href="tel:+880099999999">+880 099 999 999</a></p>
        <p><i class="fa-solid fa-envelope" aria-hidden="true"></i> <a href="mailto:paradisefood@gmail.com">paradisefood@gmail.com</a></p>
        <p><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Sylhet, Bangladesh</p>
      </div>

      <form class="form-card" action="<?= url('contact.php') ?>" method="POST">
        <?= csrf_field() ?>
        <div class="hp-field" aria-hidden="true">
          <label for="c-website">Website</label>
          <input type="text" id="c-website" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="form-group">
          <label for="c-name">Full name</label>
          <input type="text" id="c-name" name="name" required maxlength="100" autocomplete="name" value="<?= e($contactOld['name'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="c-email">Email</label>
          <input type="email" id="c-email" name="email" required maxlength="200" autocomplete="email" value="<?= e($contactOld['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="c-subject">Subject</label>
          <input type="text" id="c-subject" name="subject" required maxlength="200" value="<?= e($contactOld['subject'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="c-message">Message</label>
          <textarea id="c-message" name="message" required maxlength="3000" rows="5"><?= e($contactOld['message'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn--primary">Send Message</button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
