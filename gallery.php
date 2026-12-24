<?php
/**
 * Filterable food gallery (database-driven) with lightbox.
 */
require __DIR__ . '/includes/bootstrap.php';

$active = trim(input_str($_GET['category'] ?? ''));
if ($active !== '' && !in_array($active, CATEGORIES, true)) {
    $active = '';
}

$items = [];
if (content_tables_ready()) {
    $items = $active !== ''
        ? db_all('SELECT * FROM gallery_items WHERE category = ? ORDER BY id ASC', [$active])
        : db_all('SELECT * FROM gallery_items ORDER BY category, id');
}

$pageTitle = 'Gallery';
$activeNav = 'gallery';
require __DIR__ . '/includes/header.php';
?>

<div class="page">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Feast for the eyes</span>
      <h2>Food Gallery</h2>
      <p><?= count($items) ?> photo<?= count($items) === 1 ? '' : 's' ?> from our kitchen and our travels. Tap any photo to view it full size.</p>
    </div>

    <div class="pill-row pill-row--filters">
      <a class="pill<?= $active === '' ? ' is-active' : '' ?>"<?= $active === '' ? ' aria-current="true"' : '' ?> href="<?= url('gallery.php') ?>">All</a>
      <?php foreach (CATEGORIES as $cat): ?>
        <a class="pill<?= $active === $cat ? ' is-active' : '' ?>"<?= $active === $cat ? ' aria-current="true"' : '' ?> href="<?= url('gallery.php?category=' . urlencode($cat)) ?>"><?= e($cat) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($items): ?>
      <div class="gallery-grid">
        <?php foreach ($items as $item): ?>
          <button class="gallery-item reveal" type="button"
                  aria-label="View <?= e($item['title']) ?> (<?= e($item['category']) ?>)">
            <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['title']) ?>" loading="lazy" decoding="async">
            <span class="gallery-item__tag"><?= e($item['category']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <span class="empty-state__icon" aria-hidden="true"><i class="fa-solid fa-camera"></i></span>
        <h3>No photos here yet</h3>
        <p><?= $active !== '' ? 'No photos in this category yet. Try another category or view the full gallery.' : 'No photos have been added to the gallery yet. Please check back soon.' ?></p>
        <?php if ($active !== ''): ?>
          <a class="btn btn--ghost" href="<?= url('gallery.php') ?>">View All</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
