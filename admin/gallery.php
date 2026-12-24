<?php
/**
 * Admin — gallery management (create / update / delete + image upload).
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
require_upgraded();

$action = input_str($_GET['action'] ?? 'list');
$id     = (int) ($_GET['id'] ?? 0);

/* ----------------------------- Write actions ----------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = input_str($_POST['do'] ?? '');

    if ($do === 'save') {
        $title    = trim(input_str($_POST['title'] ?? ''));
        $category = trim(input_str($_POST['category'] ?? ''));
        $editId   = (int) input_str($_POST['id'] ?? 0);

        // Failed validation: remember what the admin typed and return to the form.
        $fail = function (string $message) use ($editId): void {
            form_stash_set('admin_gallery', [
                'title'    => input_str($_POST['title'] ?? ''),
                'category' => input_str($_POST['category'] ?? ''),
            ]);
            flash_set('error', $message);
            redirect($editId > 0
                ? url('admin/gallery.php?action=edit&id=' . $editId)
                : url('admin/gallery.php?action=new'));
        };

        if ($title === '' || mb_strlen($title) > 200) {
            $fail('Please provide a title (up to 200 characters).');
        }
        if (!in_array($category, CATEGORIES, true)) {
            $fail('Please choose a valid category.');
        }

        $existing = null;
        if ($editId > 0) {
            $existing = db_one('SELECT image FROM gallery_items WHERE id = ?', [$editId]);
            if (!$existing) {
                flash_set('error', 'That photo no longer exists.');
                redirect(url('admin/gallery.php'));
            }
        }

        $upload = handle_image_upload('image');
        if (!$upload['ok']) {
            $fail($upload['error']);
        }

        if ($editId > 0) {
            $image = $upload['filename'] ?? $existing['image'];
            db_exec('UPDATE gallery_items SET title = ?, category = ?, image = ? WHERE id = ?',
                [$title, $category, $image, $editId]);
            if ($upload['filename'] && $existing['image'] && $existing['image'] !== $upload['filename']) {
                delete_uploaded_image($existing['image']);
            }
            flash_set('success', 'Gallery photo updated.');
        } else {
            if ($upload['filename'] === null) {
                $fail('Please choose an image to upload.');
            }
            db_insert('INSERT INTO gallery_items (title, category, image, created_at) VALUES (?, ?, ?, NOW())',
                [$title, $category, $upload['filename']]);
            flash_set('success', 'Gallery photo added.');
        }
        redirect(url('admin/gallery.php'));
    }

    if ($do === 'delete') {
        $deleteId = (int) input_str($_POST['id'] ?? 0);
        $existing = db_one('SELECT image FROM gallery_items WHERE id = ?', [$deleteId]);
        if ($existing) {
            db_exec('DELETE FROM gallery_items WHERE id = ?', [$deleteId]);
            delete_uploaded_image($existing['image']);
            flash_set('success', 'Gallery photo deleted.');
        } else {
            flash_set('error', 'That photo no longer exists.');
        }
        redirect(url('admin/gallery.php'));
    }

    redirect(url('admin/gallery.php'));
}

/* ----------------------------- Read views ----------------------------- */

$editing = null;
if ($action === 'edit') {
    $editing = db_one('SELECT * FROM gallery_items WHERE id = ?', [$id]);
    if (!$editing) {
        flash_set('error', 'Photo not found.');
        redirect(url('admin/gallery.php'));
    }
}

$items = db_all('SELECT * FROM gallery_items ORDER BY category, id');

// Re-fill the form with the admin's last submitted values after a failed save.
$form = ($action === 'new' || $editing)
    ? array_merge($editing ?? [], form_stash_get('admin_gallery'))
    : [];

$pageTitle = $editing ? 'Edit Photo' : ($action === 'new' ? 'Add Photo' : 'Gallery');
$active = 'gallery';
require __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'new' || $editing): ?>

  <div class="panel">
    <div class="panel__head">
      <h2><?= $editing ? 'Edit Photo' : 'Add a Gallery Photo' ?></h2>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/gallery.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to Gallery</a>
    </div>

    <form method="POST" enctype="multipart/form-data" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="save">
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

      <div class="form-group">
        <label for="g-title">Title *</label>
        <input type="text" id="g-title" name="title" required maxlength="200" value="<?= e($form['title'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="g-category">Category *</label>
        <select id="g-category" name="category" required>
          <?php foreach (CATEGORIES as $cat): ?>
            <option value="<?= e($cat) ?>" <?= ($form['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group full">
        <label for="g-image">Image<?= $editing ? ' — leave empty to keep the current one' : ' *' ?></label>
        <input type="file" id="g-image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" <?= $editing ? '' : 'required' ?>>
        <p class="form-hint">JPG, PNG, WEBP or GIF, up to <?= (int) (MAX_UPLOAD_BYTES / 1048576) ?> MB.</p>
        <?php if ($editing): ?>
          <img src="<?= e(image_url($editing['image'])) ?>" alt="Current photo"
               style="width:120px;height:120px;object-fit:cover;border-radius:10px;margin-top:.6rem;">
        <?php endif; ?>
      </div>

      <div class="form-group full" style="margin-bottom:0;">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Update Photo' : 'Add Photo' ?></button>
      </div>
    </form>
  </div>

<?php else: ?>

  <div class="panel">
    <div class="panel__head">
      <h2>Gallery Photos (<?= count($items) ?>)</h2>
      <a class="btn btn--primary btn--sm" href="<?= url('admin/gallery.php?action=new') ?>"><i class="fa-solid fa-plus"></i> Add Photo</a>
    </div>

    <div class="gallery-grid">
      <?php foreach ($items as $item): ?>
        <div style="position:relative;">
          <div class="gallery-item" style="cursor:default;">
            <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
            <span class="gallery-item__tag"><?= e($item['category']) ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.5rem .2rem 0;">
            <small class="muted"><?= e($item['title']) ?></small>
            <span style="display:flex;gap:.4rem;">
              <a class="btn btn--ghost btn--sm" href="<?= url('admin/gallery.php?action=edit&id=' . (int) $item['id']) ?>"
                 aria-label="Edit <?= e($item['title']) ?>" title="Edit"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
              <form method="POST" data-confirm="Delete “<?= e($item['title']) ?>” from the gallery?" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="delete">
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <button type="submit" class="btn btn--danger btn--sm" aria-label="Delete <?= e($item['title']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            </span>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$items): ?>
        <div class="empty-state" style="grid-column:1/-1;">
          <i class="fa-solid fa-camera"></i>
          <p>No gallery photos yet.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
