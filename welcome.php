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
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
     FROM recipes r ORDER BY r.created_at DESC LIMIT 3'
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
        <a class="btn btn--ghost" href="<?= url('profile.php') ?>"><i class="fa-solid fa-id-card"></i> My Profile</a>
        <?php if ($user['role'] === 'admin'): ?>
          <a class="btn btn--ghost" href="<?= url('admin/index.php') ?>"><i class="fa-solid fa-gauge-high"></i> Admin Dashboard</a>
        <?php endif; ?>
      </div>
    </div>

    <section style="padding-top:1.5rem;">
      <div class="section-head" style="margin-bottom:2rem;text-align:left;">
        <span class="eyebrow">Your collection</span>
        <h2>Loved Recipes</h2>
      </div>

      <?php if ($likedRecipes): ?>
        <div class="card-grid">
          <?php foreach ($likedRecipes as $r): $recipe = $r; $liked = true; include __DIR__ . '/includes/recipe-card.php'; endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <i class="fa-regular fa-heart"></i>
          <p>You haven't loved any recipes yet. Tap the heart on a recipe to save it here.</p>
          <a class="btn btn--primary" href="<?= url('recipes.php') ?>">Find Something Delicious</a>
        </div>
      <?php endif; ?>
    </section>

    <section class="section-alt" style="border-radius:var(--radius);padding:3rem 4%;">
      <div class="section-head">
        <span class="eyebrow">Fresh from the kitchen</span>
        <h2>Latest Recipes</h2>
      </div>
      <div class="card-grid">
        <?php foreach ($recent as $r): $recipe = $r; $liked = false; include __DIR__ . '/includes/recipe-card.php'; endforeach; ?>
      </div>
    </section>

  </div>
</div>

<style>
  .welcome-hero {
    display: flex; align-items: center; justify-content: space-between;
    gap: 2rem; flex-wrap: wrap;
    background: var(--card); border-radius: var(--radius);
    padding: 2.4rem 2.2rem; box-shadow: var(--shadow-sm);
  }
  .welcome-hero__title { font-size: clamp(1.9rem, 4vw, 2.8rem); }
  .welcome-hero__actions { display: flex; gap: .8rem; flex-wrap: wrap; }
  @media (max-width: 700px) {
    .welcome-hero { padding: 1.6rem 1.3rem; gap: 1.2rem; }
    .welcome-hero__title { font-size: 1.55rem; }
    .welcome-hero__actions { width: 100%; }
    .welcome-hero__actions .btn { flex: 1 1 auto; }
  }
</style>

<?php require __DIR__ . '/includes/footer.php'; ?>
