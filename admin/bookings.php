<?php
/**
 * Admin — service bookings: view requests, update status, delete.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
require_upgraded();

$statuses = ['pending', 'confirmed', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = input_str($_POST['do'] ?? '');
    $id = (int) input_str($_POST['id'] ?? 0);

    if ($do === 'status' && $id > 0) {
        $status = input_str($_POST['status'] ?? '');
        if (!in_array($status, $statuses, true)) {
            flash_set('error', 'Please choose a valid booking status.');
            redirect(url('admin/bookings.php'));
        }
        if (db_one('SELECT id FROM service_bookings WHERE id = ?', [$id])) {
            db_exec('UPDATE service_bookings SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $id]);
            flash_set('success', 'Booking marked as ' . $status . '.');
        } else {
            flash_set('error', 'That booking no longer exists.');
        }
        redirect(url('admin/bookings.php'));
    }

    if ($do === 'delete' && $id > 0) {
        if (db_one('SELECT id FROM service_bookings WHERE id = ?', [$id])) {
            db_exec('DELETE FROM service_bookings WHERE id = ?', [$id]);
            flash_set('success', 'Booking deleted.');
        } else {
            flash_set('error', 'That booking no longer exists.');
        }
        redirect(url('admin/bookings.php'));
    }

    redirect(url('admin/bookings.php'));
}

/* ----------------------------- Filters ----------------------------- */

$status = input_str($_GET['status'] ?? 'all');
if ($status !== 'all' && !in_array($status, $statuses, true)) {
    $status = 'all';
}
$q = trim(input_str($_GET['q'] ?? ''));

$where  = [];
$params = [];
if ($status !== 'all') {
    $where[]  = 'b.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $like = '%' . like_escape($q) . '%';
    $where[] = "(u.username LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR s.title LIKE ? ESCAPE '!' OR b.notes LIKE ? ESCAPE '!')";
    array_push($params, $like, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$page      = max(1, (int) ($_GET['page'] ?? 1));
$perPage   = 25;
$joinSql   = 'FROM service_bookings b
              LEFT JOIN services s ON s.id = b.service_id
              LEFT JOIN users u ON u.id = b.user_id';
$totalRows = (int) db_val("SELECT COUNT(*) $joinSql $whereSql", $params);
$page      = min($page, max(1, (int) ceil($totalRows / $perPage)));
$offset    = ($page - 1) * $perPage;
$bookings  = db_all(
    "SELECT b.*, s.title AS service_title, s.icon AS service_icon, u.username, u.email
     $joinSql
     $whereSql
     ORDER BY b.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$countRows = db_all('SELECT status, COUNT(*) AS total FROM service_bookings GROUP BY status');
$counts = ['pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($countRows as $row) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int) $row['total'];
    }
}
$totalAll = array_sum($counts);

$pageTitle = 'Service Bookings';
$active = 'bookings';
require __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel__head">
    <h2>Bookings (<?= $totalRows ?>)</h2>
    <div style="display:flex;gap:.7rem;flex-wrap:wrap;">
      <form method="GET" class="search-box" style="flex:0 1 260px;" role="search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search customer, service, notes…" aria-label="Search bookings">
        <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
      </form>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/services.php') ?>"><i class="fa-solid fa-bell-concierge"></i> Manage Services</a>
    </div>
  </div>

  <div class="pill-row" style="justify-content:flex-start;margin-bottom:1.4rem;">
    <?php
    $filters = ['all' => 'All'] + array_combine($statuses, array_map('ucfirst', $statuses));
    foreach ($filters as $key => $label):
        $count = $key === 'all' ? $totalAll : $counts[$key];
        $qs = ['status' => $key];
        if ($q !== '') {
            $qs['q'] = $q;
        }
    ?>
      <a class="pill<?= $status === $key ? ' is-active' : '' ?>" href="<?= url('admin/bookings.php?' . http_build_query($qs)) ?>">
        <?= e($label) ?> <span style="opacity:.7;">(<?= $count ?>)</span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>Customer</th><th>Service</th><th>Date &amp; Time</th><th>Status</th><th>Requested</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= (int) $b['id'] ?></td>
          <td>
            <?php if (!empty($b['username'])): ?>
              <strong><?= e($b['username']) ?></strong><br>
              <a href="mailto:<?= e($b['email']) ?>" class="muted" style="font-size:.82rem;"><?= e($b['email']) ?></a>
            <?php else: ?>
              <span class="muted">Deleted user</span>
            <?php endif; ?>
          </td>
          <td>
            <?= e($b['service_title'] ?? 'Service removed') ?>
            <?php if (!empty($b['notes'])): ?>
              <br><span class="muted" style="font-size:.8rem;"><?= e(excerpt((string) ($b['notes'] ?? ''), 16)) ?></span>
            <?php endif; ?>
          </td>
          <td>
            <?= e(date('D, M j, Y', strtotime($b['booking_date']))) ?><br>
            <span class="muted" style="font-size:.8rem;"><?= e($b['time_slot']) ?></span>
          </td>
          <td><span class="status-badge status-badge--<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td>
          <td>
            <?= e(date('M j, Y H:i', strtotime($b['created_at']))) ?>
            <?php if (!empty($b['rescheduled_at'])): ?>
              <br><span class="muted" style="font-size:.78rem;"><i class="fa-solid fa-rotate"></i> Rescheduled <?= e(date('M j, Y H:i', strtotime($b['rescheduled_at']))) ?></span>
            <?php endif; ?>
          </td>
          <td>
            <div class="actions">
              <?php if ($b['status'] === 'pending'): ?>
                <form method="POST" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="do" value="status">
                  <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                  <input type="hidden" name="status" value="confirmed">
                  <button type="submit" class="btn btn--primary btn--sm"><i class="fa-solid fa-check"></i> Approve</button>
                </form>
              <?php endif; ?>
              <form method="POST" style="display:inline-flex;gap:.4rem;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="status">
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <select name="status" aria-label="Booking status" style="padding:.4rem .6rem;border:1.5px solid var(--line);border-radius:8px;font-family:var(--font-body);font-size:.82rem;background:var(--cream);">
                  <?php foreach ($statuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn--ghost btn--sm">Update</button>
              </form>
              <form method="POST" data-confirm="Delete this booking request?" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="delete">
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                <button type="submit" class="btn btn--danger btn--sm" aria-label="Delete booking #<?= (int) $b['id'] ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$bookings): ?><tr><td colspan="7" class="muted">No bookings found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= paginate($totalRows, $perPage, $page) ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
