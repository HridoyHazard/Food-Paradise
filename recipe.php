<?php
/**
 * Recipe detail page: ingredients, steps, video, article link, likes, views.
 */
require __DIR__ . '/includes/bootstrap.php';

$id = (int) input_str($_GET['id'] ?? 0);
if ($id <= 0 || !content_tables_ready()) {
    http_response_code(404);
    flash_set('error', 'Recipe not found.');
    redirect(url('recipes.php'));
}

$recipe = db_one(
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
     FROM recipes r WHERE r.id = ?',
    [$id]
);
if (!$recipe) {
    http_response_code(404);
    flash_set('error', 'Recipe not found.');
    redirect(url('recipes.php'));
}

// Count the view (once per session per recipe).
$viewedKey = 'viewed_recipe_' . $id;
if (empty($_SESSION[$viewedKey])) {
    db_exec('UPDATE recipes SET views = views + 1 WHERE id = ?', [$id]);
    $_SESSION[$viewedKey] = true;
    $recipe['views'] = (int) $recipe['views'] + 1;
}

$user  = current_user();
$liked = $user ? (bool) db_val('SELECT 1 FROM recipe_likes WHERE user_id = ? AND recipe_id = ?', [$user['id'], $id]) : false;

$related = db_all(
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
     FROM recipes r WHERE r.category = ? AND r.id <> ? ORDER BY r.created_at DESC LIMIT 3',
    [$recipe['category'], $id]
);

$likedRelated = [];
if ($related && $user) {
    $placeholders = implode(',', array_fill(0, count($related), '?'));
    $likeRows = db_all(
        "SELECT recipe_id FROM recipe_likes WHERE user_id = ? AND recipe_id IN ($placeholders)",
        array_merge([$user['id']], array_column($related, 'id'))
    );
    $likedRelated = array_flip(array_map('intval', array_column($likeRows, 'recipe_id')));
}

$pageTitle = $recipe['title'];
$metaDescription = excerpt((string) ($recipe['description'] ?? ''), 30);
$activeNav = 'recipes';
$preloadImage = $recipe['image'];
$preloadSizes = '(max-width: 991px) 92vw, 560px';
require __DIR__ . '/includes/header.php';
?>

<div class="page">
  <div class="container">

    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?= url('index.php') ?>">Home</a> &rsaquo;
      <a href="<?= url('recipes.php') ?>">Recipes</a> &rsaquo;
      <a href="<?= url('recipes.php?category=' . urlencode($recipe['category'])) ?>"><?= e($recipe['category']) ?></a> &rsaquo;
      <span><?= e($recipe['title']) ?></span>
    </nav>

    <div class="recipe-hero">
      <div class="recipe-hero__image reveal">
        <img src="<?= e(image_url($recipe['image'])) ?>"<?= image_srcset($recipe['image']) ?>
             sizes="(max-width: 991px) 92vw, 560px" alt="<?= e($recipe['title']) ?>"
             width="800" height="600" fetchpriority="high" decoding="async">
      </div>
      <div class="reveal">
        <span class="eyebrow"><?= e($recipe['category']) ?></span>
        <h1 class="recipe-hero__title"><?= e($recipe['title']) ?></h1>
        <p class="muted"><?= e($recipe['description']) ?></p>

        <div class="recipe-hero__meta">
          <?php if (!empty($recipe['prep_time'])): ?>
            <div class="meta-tile"><i class="fa-regular fa-clock" aria-hidden="true"></i><b><?= (int) $recipe['prep_time'] ?> min</b><span>Prep</span></div>
          <?php endif; ?>
          <?php if (!empty($recipe['cook_time'])): ?>
            <div class="meta-tile"><i class="fa-solid fa-fire" aria-hidden="true"></i><b><?= (int) $recipe['cook_time'] ?> min</b><span>Cook</span></div>
          <?php endif; ?>
          <?php if (!empty($recipe['servings'])): ?>
            <div class="meta-tile"><i class="fa-solid fa-utensils" aria-hidden="true"></i><b><?= (int) $recipe['servings'] ?></b><span>Serves</span></div>
          <?php endif; ?>
          <div class="meta-tile"><i class="fa-solid fa-gauge-simple-high" aria-hidden="true"></i><b><?= e($recipe['difficulty'] ?: '—') ?></b><span>Level</span></div>
          <div class="meta-tile"><i class="fa-regular fa-eye" aria-hidden="true"></i><b><?= number_format((int) $recipe['views']) ?></b><span>Views</span></div>
        </div>

        <div class="recipe-actions">
          <button class="like-btn<?= $liked ? ' is-liked' : '' ?>" type="button"
                  data-recipe="<?= (int) $recipe['id'] ?>"
                  aria-pressed="<?= $liked ? 'true' : 'false' ?>">
            <i class="fa<?= $liked ? 's' : 'r' ?> fa-heart" aria-hidden="true"></i>
            <span class="like-btn__count"><?= (int) $recipe['likes'] > 0 ? number_format((int) $recipe['likes']) : '' ?></span>
            <span class="like-btn__label"><?= $liked ? 'Loved' : 'Love this' ?></span>
          </button>
          <?php $articleUrl = safe_url($recipe['article_url'] ?? ''); ?>
          <?php if ($articleUrl !== ''): ?>
            <a class="btn btn--ghost" href="<?= e($articleUrl) ?>" target="_blank" rel="noopener noreferrer">
              <i class="fa-regular fa-newspaper" aria-hidden="true"></i> Read Article
            </a>
          <?php endif; ?>
          <?php $videoUrl = safe_url($recipe['video_url'] ?? ''); ?>
          <?php if ($videoUrl !== ''): ?>
            <a class="btn btn--ghost" href="<?= e($videoUrl) ?>" target="_blank" rel="noopener noreferrer">
              <i class="fa-brands fa-youtube" aria-hidden="true"></i> Watch Video
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="recipe-body">
      <aside class="reveal">
        <div class="form-card">
          <h3>Ingredients</h3>
          <?= lines_to_list((string) $recipe['ingredients']) ?>
        </div>
      </aside>
      <div class="reveal">
        <div class="form-card">
          <h3>Preparation</h3>
          <?= lines_to_list((string) $recipe['steps'], true) ?>
        </div>
      </div>
    </div>

    <?php if ($related): ?>
      <section class="related-section">
        <div class="section-head">
          <span class="eyebrow">Keep exploring</span>
          <h2>More <?= e($recipe['category']) ?> Recipes</h2>
        </div>
        <div class="card-grid">
          <?php foreach ($related as $r): $recipe = $r; $liked = isset($likedRelated[(int) $r['id']]); include __DIR__ . '/includes/recipe-card.php'; endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
