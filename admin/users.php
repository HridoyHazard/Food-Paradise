<?php
/**
 * Admin — user accounts: list, promote/demote admins, delete.
 * A user cannot demote or delete themselves (avoids lock-out).
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
$me = require_admin();
require_upgraded();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = input_str($_POST['do'] ?? '');
    $id = (int) input_str($_POST['id'] ?? 0);

    if ($id === (int) $me['id']) {
        flash_set('error', 'You cannot modify your own account here.');
        redirect(url('admin/users.php'));
    }

    if ($do === 'toggle_role' && $id > 0) {
        $target = db_one('SELECT role FROM users WHERE id = ?', [$id]);
        if ($target) {
            $newRole = $target['role'] === 'admin' ? 'user' : 'admin';
            db_exec('UPDATE users SET role = ? WHERE id = ?', [$newRole, $id]);
            flash_set('success', 'User role updated to ' . $newRole . '.');
        } else {
            flash_set('error', 'That user no longer exists.');
        }
        redirect(url('admin/users.php'));
    }

    if ($do === 'delete' && $id > 0) {
        if (db_one('SELECT id FROM users WHERE id = ?', [$id])) {
            db()->begin_transaction();
            try {
                db_exec('DELETE FROM recipe_likes WHERE user_id = ?', [$id]);
                db_exec('DELETE FROM service_bookings WHERE user_id = ?', [$id]);
                db_exec('DELETE FROM users WHERE id = ?', [$id]);
                db()->commit();
            } catch (Throwable $e) {
                db()->rollback();
                throw $e;
            }
            flash_set('success', 'User, their likes and bookings deleted.');
        } else {
            flash_set('error', 'That user no longer exists.');
        }
        redirect(url('admin/users.php'));
    }

    redirect(url('admin/users.php'));
}

$q = trim(input_str($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$baseSelect = 'SELECT u.id, u.username, u.email, u.role, u.created_at,
                      (SELECT COUNT(*) FROM recipe_likes l WHERE l.user_id = u.id) AS like_count
               FROM users u';
$whereSql  = $q !== '' ? "WHERE u.username LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!'" : '';
$countP    = $q !== '' ? ['%' . like_escape($q) . '%', '%' . like_escape($q) . '%'] : [];
$totalRows = (int) db_val("SELECT COUNT(*) FROM users u $whereSql", $countP);
$page      = min($page, max(1, (int) ceil($totalRows / $perPage)));
$offset    = ($page - 1) * $perPage;
$users     = db_all("$baseSelect $whereSql ORDER BY u.id DESC LIMIT $perPage OFFSET $offset", $countP);

$pageTitle = 'Users';
$active = 'users';
require __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel__head">
    <h2>Members (<?= $totalRows ?>)</h2>
    <form method="GET" class="search-box" style="flex:0 1 260px;" role="search">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search users…" aria-label="Search users">
    </form>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>Username</th><th>Email</th><th>Role</th><th>Joined</th><th>Likes</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><?= (int) $u['id'] ?></td>
          <td><?= e($u['username']) ?><?= (int) $u['id'] === (int) $me['id'] ? ' <span class="muted">(you)</span>' : '' ?></td>
          <td><?= e($u['email']) ?></td>
          <td>
            <?php if ($u['role'] === 'admin'): ?><span class="pill is-active" style="font-size:.75rem;">Admin</span>
            <?php else: ?><span class="pill" style="font-size:.75rem;">User</span><?php endif; ?>
          </td>
          <td><?= e(date('M j, Y', strtotime($u['created_at'] ?: 'now'))) ?></td>
          <td><?= number_format((int) $u['like_count']) ?></td>
          <td>
            <?php if ((int) $u['id'] !== (int) $me['id']): ?>
            <div class="actions">
              <form method="POST" style="display:inline;"
                    data-confirm="<?= $u['role'] === 'admin'
                        ? 'Revoke administrator access for “' . e($u['username']) . '”?'
                        : 'Give “' . e($u['username']) . '” full administrator access?' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="toggle_role">
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn btn--ghost btn--sm" type="submit">
                  <i class="fa-solid fa-<?= $u['role'] === 'admin' ? 'user' : 'shield-halved' ?>"></i>
                  <?= $u['role'] === 'admin' ? 'Make User' : 'Make Admin' ?>
                </button>
              </form>
              <form method="POST" data-confirm="Delete user “<?= e($u['username']) ?>” and all their likes and bookings?" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="delete">
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn btn--danger btn--sm" type="submit" aria-label="Delete user <?= e($u['username']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            </div>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="7" class="muted">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= paginate($totalRows, $perPage, $page) ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
