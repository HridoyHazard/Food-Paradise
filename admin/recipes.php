<?php
/**
 * Admin — recipe management (create / read / update / delete + image upload).
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
require_upgraded();

$action = $_GET['action'] ?? 'list';
$id     = (int) ($_GET['id'] ?? 0);

/* ----------------------------- Write actions ----------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $do = $_POST['do'] ?? '';

    if ($do === 'save') {
        $title       = trim($_POST['title'] ?? '');
        $category    = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $ingredients = trim($_POST['ingredients'] ?? '');
        $steps       = trim($_POST['steps'] ?? '');
        $videoUrl    = trim($_POST['video_url'] ?? '');
        $articleUrl  = trim($_POST['article_url'] ?? '');
        $prepTime    = max(0, (int) ($_POST['prep_time'] ?? 0));
        $cookTime    = max(0, (int) ($_POST['cook_time'] ?? 0));
        $servings    = max(0, (int) ($_POST['servings'] ?? 0));
        $difficulty  = in_array($_POST['difficulty'] ?? '', ['Easy', 'Medium', 'Hard'], true) ? $_POST['difficulty'] : 'Easy';
        $editId      = (int) ($_POST['id'] ?? 0);

        if ($title === '' || mb_strlen($title) > 200) {
            flash_set('error', 'Please provide a title (up to 200 characters).');
            redirect(url('admin/recipes.php'));
        }
        if (!in_array($category, CATEGORIES, true)) {
            flash_set('error', 'Please choose a valid category.');
            redirect(url('admin/recipes.php'));
        }
        foreach (['video_url' => $videoUrl, 'article_url' => $articleUrl] as $label => $u) {
            if ($u !== '' && !filter_var($u, FILTER_VALIDATE_URL)) {
                flash_set('error', 'Please provide a valid URL for the ' . str_replace('_', ' ', $label) . '.');
                redirect(url('admin/recipes.php'));
            }
        }

        $upload = handle_image_upload('image');
        if (!$upload['ok']) {
            flash_set('error', $upload['error']);
            redirect(url('admin/recipes.php'));
        }

        if ($editId > 0) { // ---- update ----
            $existing = db_one('SELECT image FROM recipes WHERE id = ?', [$editId]);
            if (!$existing) {
                flash_set('error', 'That recipe no longer exists.');
                redirect(url('admin/recipes.php'));
            }
            $image = $upload['filename'] ?? $existing['image'];
            db_exec(
                'UPDATE recipes SET title = ?, category = ?, description = ?, ingredients = ?, steps = ?,
                 video_url = ?, article_url = ?, prep_time = ?, cook_time = ?, servings = ?, difficulty = ?,
                 image = ?, updated_at = NOW() WHERE id = ?',
                [$title, $category, $description, $ingredients, $steps, $videoUrl, $articleUrl,
                 $prepTime, $cookTime, $servings, $difficulty, $image, $editId]
            );
            if ($upload['filename'] && $existing['image'] && $existing['image'] !== $upload['filename']) {
                delete_uploaded_image($existing['image']);
            }
            flash_set('success', 'Recipe “' . $title . '” updated.');
        } else { // ---- insert ----
            $image = $upload['filename'];
            if ($image === null) {
                // Fall back to a category-appropriate stock image from img/.
                $fallbackMap = [
                    'Biryani' => 'img/biryani1.jpg', 'Curry' => 'img/p3.jpg', 'Dessert' => 'img/dessert1.jpg',
                    'Fast Food' => 'img/fastfood1.jpg', 'Noodles' => 'img/p7.jpg', 'Salad' => 'img/salad1.jpg',
                    'Seafood' => 'img/p3.jpg', 'Soup' => 'img/soup1.jpg', 'Vegan' => 'img/salad2.jpg',
                ];
                $image = $fallbackMap[$category] ?? 'img/p1.jpg';
            }
            db_insert(
                'INSERT INTO recipes (title, category, description, ingredients, steps, video_url, article_url,
                 prep_time, cook_time, servings, difficulty, image, views, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NOW(), NOW())',
                [$title, $category, $description, $ingredients, $steps, $videoUrl, $articleUrl,
                 $prepTime, $cookTime, $servings, $difficulty, $image]
            );
            flash_set('success', 'Recipe “' . $title . '” created.');
        }
        redirect(url('admin/recipes.php'));
    }

    if ($do === 'delete') {
        $deleteId = (int) ($_POST['id'] ?? 0);
        $existing = db_one('SELECT image FROM recipes WHERE id = ?', [$deleteId]);
        if ($existing) {
            db_exec('DELETE FROM recipes WHERE id = ?', [$deleteId]);
            db_exec('DELETE FROM recipe_likes WHERE recipe_id = ?', [$deleteId]);
            delete_uploaded_image($existing['image']);
            flash_set('success', 'Recipe deleted.');
        } else {
            flash_set('error', 'That recipe no longer exists.');
        }
        redirect(url('admin/recipes.php'));
    }

    redirect(url('admin/recipes.php'));
}

/* ----------------------------- Read views ----------------------------- */

$editing = null;
if ($action === 'edit') {
    $editing = db_one('SELECT * FROM recipes WHERE id = ?', [$id]);
    if (!$editing) {
        flash_set('error', 'Recipe not found.');
        redirect(url('admin/recipes.php'));
    }
}

// Optional search on the list.
$q = trim($_GET['q'] ?? '');
$recipes = $q !== ''
    ? db_all('SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
              FROM recipes r WHERE r.title LIKE ? OR r.category LIKE ? ORDER BY r.created_at DESC',
              array_fill(0, 2, '%' . like_escape($q) . '%'))
    : db_all('SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
              FROM recipes r ORDER BY r.created_at DESC');

$pageTitle = $editing ? 'Edit Recipe' : ($action === 'new' ? 'New Recipe' : 'Recipes');
$active = 'recipes';
require __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'new' || $editing): ?>

  <div class="panel">
    <div class="panel__head">
      <h2><?= $editing ? 'Edit: ' . e($editing['title']) : 'Add a New Recipe' ?></h2>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/recipes.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
    </div>

    <form method="POST" enctype="multipart/form-data" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="save">
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

      <div class="form-group">
        <label for="f-title">Title *</label>
        <input type="text" id="f-title" name="title" required maxlength="200" value="<?= e($editing['title'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="f-category">Category *</label>
        <select id="f-category" name="category" required>
          <?php foreach (CATEGORIES as $cat): ?>
            <option value="<?= e($cat) ?>" <?= ($editing['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group full">
        <label for="f-description">Short description</label>
        <textarea id="f-description" name="description" maxlength="1000" rows="2"><?= e($editing['description'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label for="f-prep">Prep time (minutes)</label>
        <input type="number" id="f-prep" name="prep_time" min="0" max="9999" value="<?= (int) ($editing['prep_time'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label for="f-cook">Cook time (minutes)</label>
        <input type="number" id="f-cook" name="cook_time" min="0" max="9999" value="<?= (int) ($editing['cook_time'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label for="f-servings">Servings</label>
        <input type="number" id="f-servings" name="servings" min="0" max="999" value="<?= (int) ($editing['servings'] ?? 0) ?>">
      </div>
      <div class="form-group">
        <label for="f-difficulty">Difficulty</label>
        <select id="f-difficulty" name="difficulty">
          <?php foreach (['Easy', 'Medium', 'Hard'] as $d): ?>
            <option value="<?= $d ?>" <?= ($editing['difficulty'] ?? 'Easy') === $d ? 'selected' : '' ?>><?= $d ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group full">
        <label for="f-ingredients">Ingredients — one per line</label>
        <textarea id="f-ingredients" name="ingredients" rows="6" placeholder="500 g basmati rice&#10;2 onions, sliced"><?= e($editing['ingredients'] ?? '') ?></textarea>
      </div>
      <div class="form-group full">
        <label for="f-steps">Preparation steps — one step per line</label>
        <textarea id="f-steps" name="steps" rows="8" placeholder="Rinse the rice until the water runs clear.&#10;Fry the onions until golden."><?= e($editing['steps'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label for="f-video">Video URL (YouTube etc.)</label>
        <input type="url" id="f-video" name="video_url" value="<?= e($editing['video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=…">
      </div>
      <div class="form-group">
        <label for="f-article">Article URL</label>
        <input type="url" id="f-article" name="article_url" value="<?= e($editing['article_url'] ?? '') ?>" placeholder="https://example.com/my-article">
      </div>

      <div class="form-group full">
        <label for="f-image">Photo<?= $editing ? ' — leave empty to keep the current one' : ' — optional' ?></label>
        <input type="file" id="f-image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
        <p class="form-hint">JPG, PNG, WEBP or GIF, up to <?= (int) (MAX_UPLOAD_BYTES / 1048576) ?> MB. A stock photo is used if none is uploaded.</p>
        <?php if ($editing): ?>
          <img src="<?= e(image_url($editing['image'])) ?>" alt="Current photo" class="admin-current-image"
               style="width:120px;height:90px;object-fit:cover;border-radius:10px;margin-top:.6rem;">
        <?php endif; ?>
      </div>

      <div class="form-group full" style="margin-bottom:0;">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Update Recipe' : 'Create Recipe' ?></button>
      </div>
    </form>
  </div>

<?php else: ?>

  <div class="panel">
    <div class="panel__head">
      <h2>All Recipes (<?= count($recipes) ?>)</h2>
      <div style="display:flex;gap:.7rem;flex-wrap:wrap;">
        <form method="GET" class="search-box" style="flex:0 1 260px;" role="search">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search recipes…" aria-label="Search recipes">
        </form>
        <a class="btn btn--primary btn--sm" href="<?= url('admin/recipes.php?action=new') ?>"><i class="fa-solid fa-plus"></i> New Recipe</a>
      </div>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Photo</th><th>Title</th><th>Category</th><th>Views</th><th>Likes</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recipes as $r): ?>
          <tr>
            <td><img class="thumb" src="<?= e(image_url($r['image'])) ?>" alt=""></td>
            <td><a href="<?= url('recipe.php?id=' . (int) $r['id']) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a></td>
            <td><?= e($r['category']) ?></td>
            <td><?= number_format((int) $r['views']) ?></td>
            <td><?= number_format((int) $r['likes']) ?></td>
            <td>
              <div class="actions">
                <a class="btn btn--ghost btn--sm" href="<?= url('admin/recipes.php?action=edit&id=' . (int) $r['id']) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                <form method="POST" data-confirm="Delete “<?= e($r['title']) ?>”? This cannot be undone." style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="do" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm"><i class="fa-solid fa-trash"></i> Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$recipes): ?><tr><td colspan="6" class="muted">No recipes found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
