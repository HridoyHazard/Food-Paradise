<?php
/**
 * "My Kitchen" — the member dashboard shown after sign-in.
 */
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$ready = content_tables_ready();

$likedRecipes = $ready ? db_all(
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
     FROM recipe_likes ml
     JOIN recipes r ON r.id = ml.recipe_id
     WHERE ml.user_id = ?
     ORDER BY ml.created_at DESC',
    [$user['id']]
) : [];

$recent = $ready ? db_all(
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes,
            EXISTS(SELECT 1 FROM recipe_likes l2 WHERE l2.recipe_id = r.id AND l2.user_id = ?) AS liked_by_me
     FROM recipes r ORDER BY r.created_at DESC LIMIT 3',
    [$user['id']]
) : [];

$pageTitle = 'My Kitchen';
require __DIR__ . '/includes/header.php';
?>

<div class="page">
  <div class="container">

    <div class="welcome-hero reveal">
      <div>
        <span class="eyebrow">My Kitchen</span>
        <h1 class="welcome-hero__title">Hey <?= e($user['username']) ?>, what are we cooking today?</h1>
        <p class="muted">Member since <?= e(date('F Y', strtotime($user['created_at'] ?: 'now'))) ?></p>
      </div>
      <div class="welcome-hero__actions">
        <a class="btn btn--primary" href="<?= url('recipes.php') ?>">Browse Recipes</a>
        <a class="btn btn--ghost" href="<?= url('profile.php') ?>"><i class="fa-solid fa-id-card" aria-hidden="true"></i> My Profile</a>
        <?php if ($user['role'] === 'admin'): ?>
          <a class="btn btn--ghost" href="<?= url('admin/index.php') ?>"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Admin Dashboard</a>
        <?php endif; ?>
      </div>
    </div>

    <section class="welcome-section">
      <div class="section-head section-head--left">
        <span class="eyebrow">Your collection</span>
        <h2>Loved Recipes</h2>
      </div>

      <?php if ($likedRecipes): ?>
        <div class="card-grid">
          <?php foreach ($likedRecipes as $cardIndex => $r): $recipe = $r; $liked = true; $eager = $cardIndex < 3; include __DIR__ . '/includes/recipe-card.php'; endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <span class="empty-state__icon" aria-hidden="true"><i class="fa-regular fa-heart"></i></span>
          <h3>No loved recipes yet</h3>
          <p>Tap the heart on a recipe to save it here and build your own collection.</p>
          <a class="btn btn--primary" href="<?= url('recipes.php') ?>">Find Something Delicious</a>
        </div>
      <?php endif; ?>
    </section>

    <section class="welcome-section welcome-section--alt">
      <div class="section-head">
        <span class="eyebrow">Fresh from the kitchen</span>
        <h2>Latest Recipes</h2>
      </div>
      <?php if ($recent): ?>
        <div class="card-grid">
          <?php foreach ($recent as $cardIndex => $r): $recipe = $r; $liked = (bool) $r['liked_by_me']; $eager = false; include __DIR__ . '/includes/recipe-card.php'; endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <span class="empty-state__icon" aria-hidden="true"><i class="fa-solid fa-utensils"></i></span>
          <h3>No recipes yet</h3>
          <p>New recipes will appear here as soon as an administrator adds them.</p>
        </div>
      <?php endif; ?>
    </section>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
