<?php
/**
 * Filterable food gallery (database-driven) with lightbox.
 */
require __DIR__ . '/includes/bootstrap.php';

$active = trim($_GET['category'] ?? '');
if ($active !== '' && !in_array($active, CATEGORIES, true)) {
    $active = '';
}

$items = [];
if (content_tables_ready()) {
    $items = $active !== ''
        ? db_all('SELECT * FROM gallery_items WHERE category = ? ORDER BY created_at DESC, id DESC', [$active])
        : db_all('SELECT * FROM gallery_items ORDER BY category, id');
}

$pageTitle = 'Gallery';
require __DIR__ . '/includes/header.php';
?>

<div class="page">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Feast for the eyes</span>
      <h2>Food Gallery</h2>
      <p><?= count($items) ?> photo<?= count($items) === 1 ? '' : 's' ?> from our kitchen and our travels. Tap any photo to view it full size.</p>
    </div>

    <div class="pill-row" style="margin-bottom:2.4rem;">
      <a class="pill<?= $active === '' ? ' is-active' : '' ?>" href="<?= url('gallery.php') ?>">All</a>
      <?php foreach (CATEGORIES as $cat): ?>
        <a class="pill<?= $active === $cat ? ' is-active' : '' ?>" href="<?= url('gallery.php?category=' . urlencode($cat)) ?>"><?= e($cat) ?></a>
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
        <i class="fa-solid fa-camera"></i>
        <p>No photos in this category yet.</p>
        <a class="btn btn--ghost" href="<?= url('gallery.php') ?>">View All</a>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
