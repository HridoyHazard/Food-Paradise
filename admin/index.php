<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
require_upgraded();

$stats = [
    'recipes'  => (int) db_val('SELECT COUNT(*) FROM recipes'),
    'views'    => (int) db_val('SELECT COALESCE(SUM(views), 0) FROM recipes'),
    'likes'    => (int) db_val('SELECT COUNT(*) FROM recipe_likes'),
    'users'    => (int) db_val('SELECT COUNT(*) FROM users'),
    'services' => (int) db_val('SELECT COUNT(*) FROM services'),
    'bookings' => (int) db_val('SELECT COUNT(*) FROM service_bookings'),
    'pending'  => (int) db_val("SELECT COUNT(*) FROM service_bookings WHERE status = 'pending'"),
    'photos'   => (int) db_val('SELECT COUNT(*) FROM gallery_items'),
    'unread'   => (int) db_val('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0'),
];

$topRecipes = db_all(
    'SELECT r.*, (SELECT COUNT(*) FROM recipe_likes l WHERE l.recipe_id = r.id) AS likes
     FROM recipes r ORDER BY r.views DESC LIMIT 5'
);
$recentMessages = db_all('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5');
$recentBookings = db_all(
    'SELECT b.*, s.title AS service_title, u.username
     FROM service_bookings b
     LEFT JOIN services s ON s.id = b.service_id
     LEFT JOIN users u ON u.id = b.user_id
     ORDER BY b.created_at DESC LIMIT 5'
);

$pageTitle = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--primary"><i class="fa-solid fa-bowl-food"></i></div>
    <div><b><?= number_format($stats['recipes']) ?></b><span>Recipes</span></div></div>
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--accent"><i class="fa-regular fa-eye"></i></div>
    <div><b><?= number_format($stats['views']) ?></b><span>Total Views</span></div></div>
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--olive"><i class="fa-solid fa-heart"></i></div>
    <div><b><?= number_format($stats['likes']) ?></b><span>Likes Given</span></div></div>
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--ink"><i class="fa-solid fa-users"></i></div>
    <div><b><?= number_format($stats['users']) ?></b><span>Members</span></div></div>
</div>

<div class="stat-grid">
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--ink"><i class="fa-solid fa-bell-concierge"></i></div>
    <div><b><?= number_format($stats['services']) ?></b><span>Services</span></div></div>
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--olive"><i class="fa-regular fa-calendar-check"></i></div>
    <div><b><?= number_format($stats['bookings']) ?></b><span>Bookings<?= $stats['pending'] ? ' · ' . $stats['pending'] . ' pending' : '' ?></span></div></div>
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--accent"><i class="fa-solid fa-camera"></i></div>
    <div><b><?= number_format($stats['photos']) ?></b><span>Gallery Photos</span></div></div>
  <div class="stat-tile"><div class="stat-tile__icon stat-tile__icon--primary"><i class="fa-solid fa-envelope"></i></div>
    <div><b><?= number_format($stats['unread']) ?></b><span>Unread Messages</span></div></div>
</div>

<div class="panel">
  <div class="panel__head">
    <h2>Most Viewed Recipes</h2>
    <a class="btn btn--primary btn--sm" href="<?= url('admin/recipes.php') ?>"><i class="fa-solid fa-plus"></i> Manage Recipes</a>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Recipe</th><th>Category</th><th>Views</th><th>Likes</th></tr></thead>
      <tbody>
        <?php foreach ($topRecipes as $r): ?>
        <tr>
          <td><a href="<?= url('recipe.php?id=' . (int) $r['id']) ?>"><?= e($r['title']) ?></a></td>
          <td><?= e($r['category']) ?></td>
          <td><?= number_format((int) $r['views']) ?></td>
          <td><?= number_format((int) $r['likes']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$topRecipes): ?><tr><td colspan="4" class="muted">No recipes yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel__head">
    <h2>Latest Bookings</h2>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/bookings.php') ?>">View All</a>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead><tr><th>Customer</th><th>Service</th><th>Date &amp; Time</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentBookings as $b): ?>
        <tr>
          <td><?= e($b['username'] ?? 'Deleted user') ?></td>
          <td><?= e($b['service_title'] ?? 'Service removed') ?></td>
          <td><?= e(date('M j, Y', strtotime($b['booking_date']))) ?> &middot; <?= e($b['time_slot']) ?></td>
          <td><span class="status-badge status-badge--<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recentBookings): ?><tr><td colspan="4" class="muted">No bookings yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel__head">
    <h2>Latest Messages</h2>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/messages.php') ?>">View All</a>
  </div>
  <?php foreach ($recentMessages as $m): ?>
    <div class="message-item<?= $m['is_read'] ? '' : ' is-unread' ?>">
      <div class="message-item__head">
        <b><?= e($m['subject']) ?></b>
        <span class="muted"><?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt;</span>
        <time><?= e(date('M j, Y H:i', strtotime($m['created_at']))) ?></time>
      </div>
      <p><?= e(excerpt($m['message'], 30)) ?></p>
    </div>
  <?php endforeach; ?>
  <?php if (!$recentMessages): ?><p class="muted">No messages yet.</p><?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
