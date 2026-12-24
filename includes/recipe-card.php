<?php
/**
 * Reusable recipe card component.
 * Expects: $recipe (row). Optional: $liked (bool) — current user already liked it.
 */
$liked = $liked ?? false;
$eager = $eager ?? false;
$likeCount = (int) ($recipe['likes'] ?? 0);
?>
<article class="recipe-card reveal">
  <a class="recipe-card__media" href="<?= url('recipe.php?id=' . (int) $recipe['id']) ?>">
    <img src="<?= e(image_url($recipe['image'])) ?>"<?= image_srcset($recipe['image']) ?>
         sizes="(max-width: 640px) 92vw, (max-width: 1024px) 46vw, 380px"
         alt="<?= e($recipe['title']) ?>" width="400" height="300"
         loading="<?= $eager ? 'eager' : 'lazy' ?>" decoding="async"<?= $eager ? ' fetchpriority="high"' : '' ?>>
    <span class="recipe-card__badge"><?= e($recipe['category']) ?></span>
  </a>
  <div class="recipe-card__body">
    <h3 class="recipe-card__title"><a href="<?= url('recipe.php?id=' . (int) $recipe['id']) ?>"><?= e($recipe['title']) ?></a></h3>
    <p class="recipe-card__excerpt"><?= e(excerpt($recipe['description'] ?? '', 16)) ?></p>
    <div class="recipe-card__meta">
      <?php if (!empty($recipe['prep_time'])): ?>
        <span><i class="fa-regular fa-clock"></i> <?= e($recipe['prep_time']) ?> min</span>
      <?php endif; ?>
      <?php if (!empty($recipe['difficulty'])): ?>
        <span><i class="fa-solid fa-gauge-simple-high"></i> <?= e($recipe['difficulty']) ?></span>
      <?php endif; ?>
      <span><i class="fa-regular fa-eye"></i> <?= number_format((int) ($recipe['views'] ?? 0)) ?></span>
    </div>
    <div class="recipe-card__actions">
      <a class="btn btn--primary btn--sm" href="<?= url('recipe.php?id=' . (int) $recipe['id']) ?>">View Recipe</a>
      <button class="like-btn<?= $liked ? ' is-liked' : '' ?>" type="button"
              data-recipe="<?= (int) $recipe['id'] ?>"
              aria-pressed="<?= $liked ? 'true' : 'false' ?>"
              aria-label="Like <?= e($recipe['title']) ?>">
        <i class="fa<?= $liked ? 's' : 'r' ?> fa-heart"></i>
        <span class="like-btn__count"><?= $likeCount ? number_format($likeCount) : '' ?></span>
      </button>
    </div>
  </div>
</article>
