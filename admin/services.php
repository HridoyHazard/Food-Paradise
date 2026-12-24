<?php
/**
 * Admin — services management (create / edit / activate / delete + optional photo).
 * These are the services shown and bookable on the public services.php page.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
require_upgraded();

$action = input_str($_GET['action'] ?? 'list');
$id     = (int) input_str($_GET['id'] ?? 0);

/* ----------------------------- Write actions ----------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = input_str($_POST['do'] ?? '');

    if ($do === 'save') {
        $title       = trim(input_str($_POST['title'] ?? ''));
        $description = trim(input_str($_POST['description'] ?? ''));
        $provider    = trim(input_str($_POST['provider'] ?? ''));
        $priceRaw    = trim(input_str($_POST['price'] ?? '0'));
        $duration    = trim(input_str($_POST['duration'] ?? ''));
        $payment     = trim(input_str($_POST['payment_method'] ?? ''));
        $icon        = input_str($_POST['icon'] ?? 'fa-bell-concierge');
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $editId      = (int) input_str($_POST['id'] ?? 0);

        // Failed validation: remember what the admin typed and return to the form.
        $fail = function (string $message) use ($editId): void {
            $stash = [];
            foreach ([
                'title', 'description', 'provider', 'price',
                'duration', 'payment_method', 'icon',
            ] as $key) {
                $stash[$key] = input_str($_POST[$key] ?? '');
            }
            $stash['is_active'] = isset($_POST['is_active']) ? 1 : 0;
            form_stash_set('admin_service', $stash);
            flash_set('error', $message);
            redirect($editId > 0
                ? url('admin/services.php?action=edit&id=' . $editId)
                : url('admin/services.php?action=new'));
        };

        if ($title === '' || mb_strlen($title) > 200) {
            $fail('Please provide a service name (up to 200 characters).');
        }
        if (mb_strlen($description) > 3000) {
            $fail('Please keep the description under 3000 characters.');
        }
        if (mb_strlen($provider) > 200 || mb_strlen($duration) > 100 || mb_strlen($payment) > 100) {
            $fail('One of the fields is too long. Please shorten it and try again.');
        }
        if ($priceRaw === '') {
            $priceRaw = '0';
        }
        if (!is_numeric($priceRaw) || (float) $priceRaw < 0 || (float) $priceRaw > 9999999.99) {
            $fail('Please enter a valid price (0 or more).');
        }
        $price = round((float) $priceRaw, 2);
        if (!isset(SERVICE_ICONS[$icon])) {
            $icon = 'fa-bell-concierge';
        }

        $existing = null;
        if ($editId > 0) {
            $existing = db_one('SELECT id, image FROM services WHERE id = ?', [$editId]);
            if (!$existing) {
                flash_set('error', 'That service no longer exists.');
                redirect(url('admin/services.php'));
            }
        }

        $upload = handle_image_upload('image');
        if (!$upload['ok']) {
            $fail($upload['error']);
        }
        $removeImage = !empty($_POST['remove_image']);

        if ($editId > 0) { // ---- update ----
            $image = $upload['filename'] ?? $existing['image'];
            if ($removeImage && !$upload['filename']) {
                $image = '';
            }
            db_exec(
                'UPDATE services SET title = ?, description = ?, provider = ?, price = ?, duration = ?,
                 payment_method = ?, icon = ?, image = ?, is_active = ?, updated_at = NOW() WHERE id = ?',
                [$title, $description, $provider, $price, $duration, $payment, $icon, $image, $isActive, $editId]
            );
            if ($existing['image'] && $existing['image'] !== $image) {
                delete_uploaded_image($existing['image']);
            }
            flash_set('success', 'Service “' . $title . '” updated.');
        } else { // ---- insert ----
            db_insert(
                'INSERT INTO services (title, description, provider, price, duration, payment_method, icon, image, is_active, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
                [$title, $description, $provider, $price, $duration, $payment, $icon, $upload['filename'] ?? '', $isActive]
            );
            flash_set('success', 'Service “' . $title . '” created.');
        }
        redirect(url('admin/services.php'));
    }

    if ($do === 'toggle') {
        $toggleId = (int) input_str($_POST['id'] ?? 0);
        if (db_one('SELECT id FROM services WHERE id = ?', [$toggleId])) {
            db_exec('UPDATE services SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ?', [$toggleId]);
            flash_set('success', 'Service visibility updated.');
        } else {
            flash_set('error', 'That service no longer exists.');
        }
        redirect(url('admin/services.php'));
    }

    if ($do === 'delete') {
        $deleteId = (int) input_str($_POST['id'] ?? 0);
        $existing = db_one('SELECT id, image FROM services WHERE id = ?', [$deleteId]);
        if ($existing) {
            db()->begin_transaction();
            try {
                db_exec('DELETE FROM service_bookings WHERE service_id = ?', [$deleteId]);
                db_exec('DELETE FROM services WHERE id = ?', [$deleteId]);
                db()->commit();
            } catch (Throwable $e) {
                db()->rollback();
                throw $e;
            }
            delete_uploaded_image($existing['image']);
            flash_set('success', 'Service and its bookings removed.');
        } else {
            flash_set('error', 'That service no longer exists.');
        }
        redirect(url('admin/services.php'));
    }

    redirect(url('admin/services.php'));
}

/* ----------------------------- Read views ----------------------------- */

$editing = null;
if ($action === 'edit') {
    $editing = db_one('SELECT * FROM services WHERE id = ?', [$id]);
    if (!$editing) {
        flash_set('error', 'Service not found.');
        redirect(url('admin/services.php'));
    }
}

$q = trim(input_str($_GET['q'] ?? ''));

// Re-fill the form with the admin's last submitted values after a failed save.
$form = ($action === 'new' || $editing)
    ? array_merge($editing ?? [], form_stash_get('admin_service'))
    : [];

$page      = max(1, (int) input_str($_GET['page'] ?? 1));
$perPage   = 20;
$like      = $q !== '' ? '%' . like_escape($q) . '%' : null;
$whereSql  = $like !== null ? "WHERE s.title LIKE ? ESCAPE '!' OR s.provider LIKE ? ESCAPE '!' OR s.description LIKE ? ESCAPE '!'" : '';
$countP    = $like !== null ? [$like, $like, $like] : [];
$totalRows = (int) db_val("SELECT COUNT(*) FROM services s $whereSql", $countP);
$page      = min($page, max(1, (int) ceil($totalRows / $perPage)));
$offset    = ($page - 1) * $perPage;
$services  = db_all(
    "SELECT s.*, (SELECT COUNT(*) FROM service_bookings b WHERE b.service_id = s.id) AS booking_count
     FROM services s $whereSql ORDER BY s.id ASC LIMIT $perPage OFFSET $offset",
    $countP
);

$pageTitle = $editing ? 'Edit Service' : ($action === 'new' ? 'New Service' : 'Services');
$active = 'services';
require __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'new' || $editing): ?>

  <div class="panel">
    <div class="panel__head">
      <h2><?= $editing ? 'Edit: ' . e($editing['title']) : 'Add a New Service' ?></h2>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/services.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
    </div>

    <form method="POST" enctype="multipart/form-data" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="save">
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

      <div class="form-group">
        <label for="s-title">Service name *</label>
        <input type="text" id="s-title" name="title" required maxlength="200" value="<?= e($form['title'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="s-provider">Provider / organization</label>
        <input type="text" id="s-provider" name="provider" maxlength="200" value="<?= e($form['provider'] ?? '') ?>" placeholder="Star Pacific">
      </div>

      <div class="form-group full">
        <label for="s-desc">Description</label>
        <textarea id="s-desc" name="description" maxlength="3000" rows="4" placeholder="What does this service include?"><?= e($form['description'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label for="s-price">Price (৳)</label>
        <input type="number" id="s-price" name="price" min="0" max="9999999.99" step="0.01"
               value="<?= e($form['price'] ?? '0') ?>">
        <p class="form-hint">Leave as 0 to show “On request”.</p>
      </div>
      <div class="form-group">
        <label for="s-duration">Duration</label>
        <input type="text" id="s-duration" name="duration" maxlength="100" value="<?= e($form['duration'] ?? '') ?>" placeholder="e.g. 2 hours / 1 session">
      </div>
      <div class="form-group">
        <label for="s-payment">Payment method</label>
        <input type="text" id="s-payment" name="payment_method" maxlength="100" value="<?= e($form['payment_method'] ?? '') ?>"
               list="payment-methods" placeholder="Bank / PayPal / bKash / Cash">
        <datalist id="payment-methods">
          <option value="Bank"><option value="PayPal"><option value="bKash"><option value="Cash">
        </datalist>
      </div>
      <div class="form-group">
        <label for="s-icon">Icon <span class="muted">(shown when there is no photo)</span></label>
        <select id="s-icon" name="icon">
          <?php foreach (SERVICE_ICONS as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= ($form['icon'] ?? 'fa-bell-concierge') === $key ? 'selected' : '' ?>>
              <?= e($label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group full">
        <label for="s-image">Service photo<?= $editing ? ' — leave empty to keep the current one' : ' — optional' ?></label>
        <div class="image-upload">
          <div class="image-upload__preview" id="serviceImagePreview">
            <?php if ($editing && trim((string) $editing['image']) !== ''): ?>
              <img src="<?= e(image_url($editing['image'])) ?>" alt="Current photo">
            <?php else: ?>
              <span class="image-upload__placeholder"><i class="fa-regular fa-image"></i><br>No photo selected</span>
            <?php endif; ?>
          </div>
          <div class="image-upload__controls">
            <input type="file" id="s-image" name="image" accept="image/jpeg,image/png,image/webp,image/gif"
                   data-preview="serviceImagePreview">
            <p class="form-hint">JPG, PNG, WEBP or GIF, up to <?= (int) (MAX_UPLOAD_BYTES / 1048576) ?> MB. Landscape photos (around 16:10) look best. Without a photo the selected icon is shown on the card.</p>
            <?php if ($editing && trim((string) $editing['image']) !== ''): ?>
              <label class="checkbox-label checkbox-label--spaced">
                <input type="checkbox" name="remove_image" value="1"> Remove current photo (use the icon instead)
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="form-group full">
        <label class="checkbox-label">
          <input type="checkbox" name="is_active" value="1" <?= !isset($form['is_active']) || (int) $form['is_active'] === 1 ? 'checked' : '' ?>>
          Visible on the public Services page (members can book it)
        </label>
      </div>

      <div class="form-group full form-group--actions">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Update Service' : 'Create Service' ?></button>
      </div>
    </form>
  </div>

<?php else: ?>

  <div class="panel">
    <div class="panel__head">
      <h2>All Services (<?= $totalRows ?>)</h2>
      <div class="panel__actions">
        <form method="GET" class="search-box search-box--admin" role="search">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search services…" aria-label="Search services">
        </form>
        <a class="btn btn--primary btn--sm" href="<?= url('admin/services.php?action=new') ?>"><i class="fa-solid fa-plus"></i> New Service</a>
        <a class="btn btn--ghost btn--sm" href="<?= url('admin/bookings.php') ?>"><i class="fa-regular fa-calendar-check"></i> Bookings</a>
        <a class="btn btn--ghost btn--sm" href="<?= url('print_pdf.php') ?>" target="_blank"><i class="fa-solid fa-file-pdf"></i> Export PDF</a>
      </div>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>#</th><th>Preview</th><th>Service</th><th>Provider</th><th>Price</th><th>Status</th><th>Bookings</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($services as $s): ?>
          <tr>
            <td><?= (int) $s['id'] ?></td>
            <td>
              <?php if (trim((string) $s['image']) !== ''): ?>
                <img class="thumb" src="<?= e(image_url($s['image'])) ?>"<?= image_srcset($s['image']) ?> sizes="64px" alt="" width="64" height="48" loading="lazy" decoding="async">
              <?php else: ?>
                <span class="admin-icon-tile"><i class="fa-solid <?= e(service_icon($s['icon'])) ?>" aria-hidden="true"></i></span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ((int) $s['is_active'] === 1): ?>
                <a href="<?= url('services.php?book=' . (int) $s['id']) ?>" target="_blank" rel="noopener"><?= e($s['title']) ?></a>
              <?php else: ?>
                <?= e($s['title']) ?>
              <?php endif; ?>
              <?php if ($s['duration'] !== ''): ?><br><span class="muted table-note"><?= e($s['duration']) ?></span><?php endif; ?>
            </td>
            <td><?= $s['provider'] !== '' ? e($s['provider']) : '<span class="muted">—</span>' ?></td>
            <td><?= e(format_price($s['price'])) ?></td>
            <td>
              <?php if ((int) $s['is_active'] === 1): ?><span class="status-badge status-badge--confirmed">Active</span>
              <?php else: ?><span class="status-badge status-badge--cancelled">Hidden</span><?php endif; ?>
            </td>
            <td><?= number_format((int) $s['booking_count']) ?></td>
            <td>
              <div class="actions">
                <a class="btn btn--ghost btn--sm" href="<?= url('admin/services.php?action=edit&id=' . (int) $s['id']) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                <form method="POST" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="do" value="toggle">
                  <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                  <button type="submit" class="btn btn--ghost btn--sm">
                    <i class="fa-solid fa-<?= (int) $s['is_active'] === 1 ? 'eye-slash' : 'eye' ?>"></i>
                    <?= (int) $s['is_active'] === 1 ? 'Hide' : 'Show' ?>
                  </button>
                </form>
                <form method="POST" class="inline-form" data-confirm="Delete service “<?= e($s['title']) ?>” and all of its bookings? This cannot be undone.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="do" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm"><i class="fa-solid fa-trash"></i> Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$services): ?><tr><td colspan="8" class="muted">No services found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <?= paginate($totalRows, $perPage, $page) ?>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
