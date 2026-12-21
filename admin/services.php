<?php
/**
 * Admin — service bookings management (the original "members" CRUD, preserved).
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
        $servicename = trim($_POST['servicename'] ?? '');
        $orgname     = trim($_POST['orgname'] ?? '');
        $payment     = trim($_POST['payment'] ?? '');
        $editId      = (int) ($_POST['id'] ?? 0);

        if ($servicename === '' || $orgname === '' || $payment === '') {
            flash_set('error', 'All fields are required.');
            redirect(url('admin/services.php'));
        }
        foreach (['servicename' => 200, 'orgname' => 200, 'payment' => 100] as $field => $max) {
            if (mb_strlen($$field) > $max) {
                flash_set('error', 'Please keep each field under ' . $max . ' characters.');
                redirect(url('admin/services.php'));
            }
        }

        if ($editId > 0) {
            if (!db_one('SELECT id FROM members WHERE id = ?', [$editId])) {
                flash_set('error', 'That service no longer exists.');
                redirect(url('admin/services.php'));
            }
            db_exec('UPDATE members SET servicename = ?, orgname = ?, payment = ? WHERE id = ?',
                [$servicename, $orgname, $payment, $editId]);
            flash_set('success', 'Service updated successfully.');
        } else {
            db_insert('INSERT INTO members (servicename, orgname, payment) VALUES (?, ?, ?)',
                [$servicename, $orgname, $payment]);
            flash_set('success', 'Service added successfully.');
        }
        redirect(url('admin/services.php'));
    }

    if ($do === 'delete') {
        $deleteId = (int) ($_POST['id'] ?? 0);
        if (db_one('SELECT id FROM members WHERE id = ?', [$deleteId])) {
            db_exec('DELETE FROM members WHERE id = ?', [$deleteId]);
            flash_set('success', 'Service removed.');
        } else {
            flash_set('error', 'That service no longer exists.');
        }
        redirect(url('admin/services.php'));
    }

    redirect(url('admin/services.php'));
}

/* ----------------------------- Views ----------------------------- */

$editing = null;
if ($action === 'edit') {
    $editing = db_one('SELECT * FROM members WHERE id = ?', [$id]);
    if (!$editing) {
        flash_set('error', 'Service not found.');
        redirect(url('admin/services.php'));
    }
}

$q = trim($_GET['q'] ?? '');
$services = $q !== ''
    ? db_all('SELECT * FROM members WHERE servicename LIKE ? OR orgname LIKE ? OR payment LIKE ? ORDER BY id DESC',
              array_fill(0, 3, '%' . like_escape($q) . '%'))
    : db_all('SELECT * FROM members ORDER BY id DESC');

$pageTitle = $editing ? 'Edit Service' : ($action === 'new' ? 'New Service' : 'Services');
$active = 'services';
require __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'new' || $editing): ?>

  <div class="panel">
    <div class="panel__head">
      <h2><?= $editing ? 'Edit Service' : 'Add a New Service' ?></h2>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/services.php') ?>"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
    </div>

    <form method="POST" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="save">
      <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

      <div class="form-group">
        <label for="s-name">Service name *</label>
        <input type="text" id="s-name" name="servicename" required maxlength="200" value="<?= e($editing['servicename'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="s-org">Organization name *</label>
        <input type="text" id="s-org" name="orgname" required maxlength="200" value="<?= e($editing['orgname'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="s-payment">Payment method *</label>
        <input type="text" id="s-payment" name="payment" required maxlength="100" value="<?= e($editing['payment'] ?? '') ?>"
               list="payment-methods" placeholder="Bank / PayPal / bKash / Cash">
        <datalist id="payment-methods">
          <option value="Bank"><option value="PayPal"><option value="bKash"><option value="Cash">
        </datalist>
      </div>

      <div class="form-group full" style="margin-bottom:0;">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Update Service' : 'Save Service' ?></button>
      </div>
    </form>
  </div>

<?php else: ?>

  <div class="panel">
    <div class="panel__head">
      <h2>Service Bookings (<?= count($services) ?>)</h2>
      <div style="display:flex;gap:.7rem;flex-wrap:wrap;">
        <form method="GET" class="search-box" style="flex:0 1 260px;" role="search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search services…">
        </form>
        <a class="btn btn--primary btn--sm" href="<?= url('admin/services.php?action=new') ?>"><i class="fa-solid fa-plus"></i> New</a>
        <a class="btn btn--ghost btn--sm" href="<?= url('print_pdf.php') ?>" target="_blank"><i class="fa-solid fa-file-pdf"></i> Export PDF</a>
      </div>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>#</th><th>Service Name</th><th>Organization</th><th>Payment Method</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($services as $s): ?>
          <tr>
            <td><?= (int) $s['id'] ?></td>
            <td><?= e($s['servicename']) ?></td>
            <td><?= e($s['orgname']) ?></td>
            <td><?= e($s['payment']) ?></td>
            <td>
              <div class="actions">
                <a class="btn btn--ghost btn--sm" href="<?= url('admin/services.php?action=edit&id=' . (int) $s['id']) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                <form method="POST" data-confirm="Delete service “<?= e($s['servicename']) ?>”?" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="do" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                  <button type="submit" class="btn btn--danger btn--sm"><i class="fa-solid fa-trash"></i> Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$services): ?><tr><td colspan="5" class="muted">No services found.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
