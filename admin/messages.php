<?php
/**
 * Admin — contact messages inbox.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
require_upgraded();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = input_str($_POST['do'] ?? '');
    $id = (int) input_str($_POST['id'] ?? 0);

    if ($do === 'read' && $id > 0) {
        if (db_one('SELECT id FROM contact_messages WHERE id = ?', [$id])) {
            db_exec('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$id]);
        } else {
            flash_set('error', 'That message no longer exists.');
        }
        redirect(url('admin/messages.php'));
    }
    if ($do === 'unread' && $id > 0) {
        if (db_one('SELECT id FROM contact_messages WHERE id = ?', [$id])) {
            db_exec('UPDATE contact_messages SET is_read = 0 WHERE id = ?', [$id]);
        } else {
            flash_set('error', 'That message no longer exists.');
        }
        redirect(url('admin/messages.php'));
    }
    if ($do === 'delete' && $id > 0) {
        if (db_one('SELECT id FROM contact_messages WHERE id = ?', [$id])) {
            db_exec('DELETE FROM contact_messages WHERE id = ?', [$id]);
            flash_set('success', 'Message deleted.');
        } else {
            flash_set('error', 'That message no longer exists.');
        }
        redirect(url('admin/messages.php'));
    }
    redirect(url('admin/messages.php'));
}

$page          = max(1, (int) ($_GET['page'] ?? 1));
$perPage       = 25;
$totalMessages = (int) db_val('SELECT COUNT(*) FROM contact_messages');
$page          = min($page, max(1, (int) ceil($totalMessages / $perPage)));
$offset        = ($page - 1) * $perPage;
$messages      = db_all("SELECT * FROM contact_messages ORDER BY is_read ASC, created_at DESC LIMIT $perPage OFFSET $offset");
$unread        = (int) db_val('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');

$pageTitle = 'Messages';
$active = 'messages';
require __DIR__ . '/includes/header.php';
?>

<div class="panel">
  <div class="panel__head">
    <h2>Inbox (<?= $totalMessages ?><?= $unread ? ' &middot; ' . $unread . ' unread' : '' ?>)</h2>
  </div>

  <?php foreach ($messages as $m): ?>
    <div class="message-item<?= $m['is_read'] ? '' : ' is-unread' ?>">
      <div class="message-item__head">
        <b><?= e($m['subject']) ?></b>
        <span class="muted"><?= e($m['name']) ?> &lt;<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>&gt;</span>
        <time><?= e(date('M j, Y H:i', strtotime($m['created_at']))) ?></time>
        <?php if (!$m['is_read']): ?><span class="pill" style="font-size:.7rem;">New</span><?php endif; ?>
      </div>
      <p><?= nl2br(e($m['message'])) ?></p>
      <div class="actions" style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <?php if ($m['is_read']): ?>
          <form method="POST"><?= csrf_field() ?><input type="hidden" name="do" value="unread"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><i class="fa-solid fa-envelope"></i> Mark Unread</button></form>
        <?php else: ?>
          <form method="POST"><?= csrf_field() ?><input type="hidden" name="do" value="read"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><i class="fa-solid fa-envelope-open"></i> Mark Read</button></form>
        <?php endif; ?>
        <form method="POST" data-confirm="Delete this message from “<?= e($m['name']) ?>”?">
          <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
          <button class="btn btn--danger btn--sm" type="submit"><i class="fa-solid fa-trash"></i> Delete</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (!$messages): ?>
    <div class="empty-state"><i class="fa-solid fa-envelope-open"></i><p>No messages yet.</p></div>
  <?php endif; ?>

  <?= paginate($totalMessages, $perPage, $page) ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
