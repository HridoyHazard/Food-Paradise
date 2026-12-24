<?php
/**
 * Browse recipes: full-text search, category filter, sorting, pagination.
 */
require __DIR__ . '/includes/bootstrap.php';

$q        = trim(input_str($_GET['q'] ?? ''));
$category = trim(input_str($_GET['category'] ?? ''));
$sort     = input_str($_GET['sort'] ?? 'newest');
$page     = max(1, (int) input_str($_GET['page'] ?? 1));
$perPage  = 9;

if ($category !== '' && !in_array($category, CATEGORIES, true)) {
    $category = '';
}
$sortMap = [
    'newest'  => 'r.created_at DESC',
    'popular' => 'views DESC, r.created_at DESC',
    'liked'   => 'likes DESC, r.created_at DESC',
    'az'      => 'r.title ASC',
];
if (!isset($sortMap[$sort])) {
    $sort = 'newest';
}

$where  = [];
$params = [];
if ($q !== '') {
    $where[]  = "(r.title LIKE ? ESCAPE '!' OR r.description LIKE ? ESCAPE '!' OR r.ingredients LIKE ? ESCAPE '!')";
    $like      = '%' . like_escape($q) . '%';
    array_push($params, $like, $like, $like);
}
if ($category !== '') {
    $where[]  = 'r.category = ?';
    $params[] = $category;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$user = current_user();
$likesSelect = $user
    ? '(SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes,
       EXISTS(SELECT 1 FROM recipe_likes l2 WHERE l2.recipe_id = r.id AND l2.user_id = ' . (int) $user['id'] . ') AS liked_by_me'
    : '(SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes, 0 AS liked_by_me';

$total = 0;
$recipes = [];
if (content_tables_ready()) {
    $total = (int) db_val("SELECT COUNT(*) FROM recipes r $whereSql", $params);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $recipes = db_all(
        "SELECT r.*, $likesSelect FROM recipes r $whereSql ORDER BY {$sortMap[$sort]} LIMIT $perPage OFFSET $offset",
        $params
    );
}

$filterQs = [];
if ($q !== '') {
    $filterQs['q'] = $q;
}
if ($sort !== 'newest') {
    $filterQs['sort'] = $sort;
}

$pageTitle = 'Recipes';
$activeNav = 'recipes';
require __DIR__ . '/includes/header.php';
?>

<div class="page">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Our kitchen</span>
      <h2>All Recipes</h2>
      <p><?= $total ?> recipe<?= $total === 1 ? '' : 's' ?> and counting — search, filter and get cooking.</p>
    </div>

    <!-- Search + filter + sort toolbar -->
    <form class="toolbar" method="GET" action="<?= url('recipes.php') ?>" role="search">
      <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search recipes or ingredients&hellip;" aria-label="Search recipes">
      </div>
      <?php if ($category !== ''): ?>
        <input type="hidden" name="category" value="<?= e($category) ?>">
      <?php endif; ?>
      <select name="sort" aria-label="Sort recipes" data-autosubmit>
        <option value="newest"  <?= $sort === 'newest'  ? 'selected' : '' ?>>Newest first</option>
        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most viewed</option>
        <option value="liked"   <?= $sort === 'liked'   ? 'selected' : '' ?>>Most loved</option>
        <option value="az"      <?= $sort === 'az'      ? 'selected' : '' ?>>A &ndash; Z</option>
      </select>
      <button type="submit" class="btn btn--primary">Apply</button>
      <?php if ($q !== '' || $category !== ''): ?>
        <a class="btn btn--ghost" href="<?= url('recipes.php') ?>">Reset</a>
      <?php endif; ?>
    </form>

    <!-- Category pills -->
    <div class="pill-row pill-row--start">
      <a class="pill<?= $category === '' ? ' is-active' : '' ?>"<?= $category === '' ? ' aria-current="true"' : '' ?>
         href="<?= e(url('recipes.php' . ($filterQs ? '?' . http_build_query($filterQs) : ''))) ?>">All</a>
      <?php foreach (CATEGORIES as $cat): ?>
        <?php $pillQs = $filterQs; $pillQs['category'] = $cat; ?>
        <a class="pill<?= $category === $cat ? ' is-active' : '' ?>"<?= $category === $cat ? ' aria-current="true"' : '' ?>
           href="<?= e(url('recipes.php?' . http_build_query($pillQs))) ?>"><?= e($cat) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($recipes): ?>
      <div class="card-grid">
        <?php foreach ($recipes as $cardIndex => $r): $recipe = $r; $liked = (bool) $r['liked_by_me']; $eager = $cardIndex < 3; include __DIR__ . '/includes/recipe-card.php'; endforeach; ?>
      </div>
      <?= paginate($total, $perPage, $page) ?>
    <?php else: ?>
      <div class="empty-state">
        <i class="fa-solid fa-magnifying-glass"></i>
        <?php if ($q !== '' || $category !== ''): ?>
          <p>No recipes match your filters. Try a different search or category.</p>
          <a class="btn btn--ghost" href="<?= url('recipes.php') ?>">Clear Filters</a>
        <?php else: ?>
          <p>No recipes yet. An administrator can add them from the dashboard.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
