<?php
/**
 * Filterable food gallery (database-driven) with lightbox.
 */
require __DIR__ . '/includes/bootstrap.php';

$active = trim(input_str($_GET['category'] ?? ''));
if ($active !== '' && !in_array($active, CATEGORIES, true)) {
    $active = '';
}

$items   = [];
$total   = 0;
$perPage = 24;
$page    = max(1, (int) input_str($_GET['page'] ?? 1));
if (content_tables_ready()) {
    $where  = $active !== '' ? 'WHERE category = ?' : '';
    $params = $active !== '' ? [$active] : [];
    $total  = (int) db_val("SELECT COUNT(*) FROM gallery_items $where", $params);
    $page   = min($page, max(1, (int) ceil($total / $perPage)));
    $offset = ($page - 1) * $perPage;
    $order  = $active !== '' ? 'id ASC' : 'category, id';
    $items  = db_all("SELECT * FROM gallery_items $where ORDER BY $order LIMIT $perPage OFFSET $offset", $params);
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
      <p><?= $total ?> photo<?= $total === 1 ? '' : 's' ?> from our kitchen and our travels. Tap any photo to view it full size.</p>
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
            <img src="<?= e(image_url($item['image'])) ?>"<?= image_srcset($item['image']) ?>
                 sizes="(max-width: 600px) 46vw, (max-width: 1024px) 30vw, 280px"
                 alt="<?= e($item['title']) ?>" width="600" height="600" loading="lazy" decoding="async">
            <span class="gallery-item__tag"><?= e($item['category']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <?= paginate($total, $perPage, $page) ?>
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
