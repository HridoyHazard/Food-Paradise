<?php
require __DIR__ . '/includes/bootstrap.php';

// Homepage content from the database (guard: not-yet-migrated installs).
$ready = content_tables_ready();
$featured = $ready ? db_all(
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
     FROM recipes r
     ORDER BY r.created_at DESC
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

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- ============ Hero ============ -->
<section class="hero" id="home">
  <video class="hero__video" muted loop playsinline preload="none"
         poster="<?= url('img/p2.jpg') ?>" data-src="<?= url('img/v1.mp4') ?>"
         aria-hidden="true" tabindex="-1"></video>
  <div class="hero__content">
    <span class="eyebrow">Cook &middot; Taste &middot; Share</span>
    <h1 class="hero__title">Welcome to Food Paradise</h1>
    <p class="hero__text">A complete food destination — recipes, articles, reviews and video tutorials from
      different cultures and categories, all in one place.</p>
    <div class="hero__cta">
      <a class="btn btn--primary" href="<?= url('recipes.php') ?>">Browse Recipes</a>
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
      <?php foreach ($featured as $recipe): ?>
        <?php $liked = in_array((int) $recipe['id'], $myLikes, true); include __DIR__ . '/includes/recipe-card.php'; ?>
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
        <img src="<?= url('img/mmmmm.jpg') ?>" alt="The Food Paradise team enjoying a meal"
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
      <div class="service-card reveal"><img src="<?= url('img/icon/chef.svg') ?>" alt="">
        <h3>Recipes</h3>
        <p>Recipes and cooking advice for everyone — helping you cook delicious meals with less stress and more joy.</p>
      </div>
      <div class="service-card reveal"><img src="<?= url('img/icon/articles.svg') ?>" alt="">
        <h3>Articles</h3>
        <p>Deep-dive articles behind every recipe. Learn the basic skills of cooking and level up your kitchen game.</p>
      </div>
      <div class="service-card reveal"><img src="<?= url('img/icon/review.svg') ?>" alt="">
        <h3>Reviews</h3>
        <p>Honest food reviews of the best restaurants — we never forget to write one, especially when it's deserved.</p>
      </div>
      <div class="service-card reveal"><img src="<?= url('img/icon/quality.svg') ?>" alt="">
        <h3>Premium Membership</h3>
        <p>Live cooking courses with our premium membership. Learn to cook step-by-step with a chef in real time.</p>
      </div>
      <div class="service-card reveal"><img src="<?= url('img/icon/camera.svg') ?>" alt="">
        <h3>Food Photography</h3>
        <p>Professional food photography for restaurants — your featured dishes, highlighted in our gallery.</p>
      </div>
      <div class="service-card reveal"><img src="<?= url('img/icon/earphones.svg') ?>" alt="">
        <h3>24&times;7 Support</h3>
        <p>The best support for our valued users — help and answers to your questions, any time of day.</p>
      </div>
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
        <p><i class="fa-solid fa-phone"></i> +880 099 999 999</p>
        <p><i class="fa-solid fa-envelope"></i> paradisefood@gmail.com</p>
        <p><i class="fa-solid fa-location-dot"></i> Sylhet, Bangladesh</p>
      </div>

      <form class="form-card" action="<?= url('contact.php') ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="hp-field" aria-hidden="true">
          <label for="c-website">Website</label>
          <input type="text" id="c-website" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="form-group">
          <label for="c-name">Full name</label>
          <input type="text" id="c-name" name="name" required maxlength="100" autocomplete="name">
        </div>
        <div class="form-group">
          <label for="c-email">Email</label>
          <input type="email" id="c-email" name="email" required maxlength="200" autocomplete="email">
        </div>
        <div class="form-group">
          <label for="c-subject">Subject</label>
          <input type="text" id="c-subject" name="subject" required maxlength="200">
        </div>
        <div class="form-group">
          <label for="c-message">Message</label>
          <textarea id="c-message" name="message" required maxlength="3000"></textarea>
        </div>
        <button type="submit" class="btn btn--primary">Send Message</button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
