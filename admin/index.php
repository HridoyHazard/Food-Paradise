<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
require_upgraded();

$stats = db_one(
    "SELECT
        (SELECT COUNT(*) FROM recipes) AS recipes,
        (SELECT COALESCE(SUM(views), 0) FROM recipes) AS views,
        (SELECT COUNT(*) FROM recipe_likes) AS likes,
        (SELECT COUNT(*) FROM users) AS users,
        (SELECT COUNT(*) FROM services) AS services,
        (SELECT COUNT(*) FROM service_bookings) AS bookings,
        (SELECT COUNT(*) FROM service_bookings WHERE status = 'pending') AS pending,
        (SELECT COUNT(*) FROM gallery_items) AS photos,
        (SELECT COUNT(*) FROM contact_messages WHERE is_read = 0) AS unread"
) ?: [];
foreach ($stats as $key => $value) {
    $stats[$key] = (int) $value;
}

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
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$pageTitle = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<section class="admin-welcome">
  <div>
    <span class="eyebrow">Overview</span>
    <h2><?= e($greeting) ?>, <?= e($adminUser['username']) ?></h2>
    <p>Here is what is happening across Food Paradise today.<?php if ($stats['pending']): ?> You have <strong><?= $stats['pending'] ?> pending booking<?= $stats['pending'] === 1 ? '' : 's' ?></strong> to review.<?php endif; ?></p>
  </div>
  <div class="admin-welcome__actions">
    <a class="btn btn--primary btn--sm" href="<?= url('admin/recipes.php?action=new') ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> New Recipe</a>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/gallery.php?action=new') ?>"><i class="fa-solid fa-camera" aria-hidden="true"></i> Add Photo</a>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/services.php?action=new') ?>"><i class="fa-solid fa-bell-concierge" aria-hidden="true"></i> New Service</a>
    <a class="btn btn--ghost btn--sm" href="<?= url('admin/bookings.php') ?>"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings<?= $stats['pending'] ? ' (' . $stats['pending'] . ')' : '' ?></a>
  </div>
</section>

<div class="stat-grid" aria-label="Site statistics">
  <a class="stat-tile" href="<?= url('admin/recipes.php') ?>"><span class="stat-tile__icon stat-tile__icon--primary"><i class="fa-solid fa-bowl-food" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['recipes']) ?></b><span>Recipes</span></div></a>
  <a class="stat-tile" href="<?= url('admin/recipes.php') ?>"><span class="stat-tile__icon stat-tile__icon--accent"><i class="fa-regular fa-eye" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['views']) ?></b><span>Total Views</span></div></a>
  <a class="stat-tile" href="<?= url('admin/recipes.php') ?>"><span class="stat-tile__icon stat-tile__icon--olive"><i class="fa-solid fa-heart" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['likes']) ?></b><span>Recipe Likes</span></div></a>
  <a class="stat-tile" href="<?= url('admin/users.php') ?>"><span class="stat-tile__icon stat-tile__icon--ink"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['users']) ?></b><span>Members</span></div></a>
  <a class="stat-tile" href="<?= url('admin/services.php') ?>"><span class="stat-tile__icon stat-tile__icon--ink"><i class="fa-solid fa-bell-concierge" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['services']) ?></b><span>Services</span></div></a>
  <a class="stat-tile" href="<?= url('admin/bookings.php') ?>"><span class="stat-tile__icon stat-tile__icon--olive"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['bookings']) ?></b><span>Bookings<?= $stats['pending'] ? ' · ' . $stats['pending'] . ' pending' : '' ?></span></div></a>
  <a class="stat-tile" href="<?= url('admin/gallery.php') ?>"><span class="stat-tile__icon stat-tile__icon--accent"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['photos']) ?></b><span>Gallery Photos</span></div></a>
  <a class="stat-tile" href="<?= url('admin/messages.php') ?>"><span class="stat-tile__icon stat-tile__icon--primary"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
    <div><b><?= number_format($stats['unread']) ?></b><span>Unread Messages</span></div></a>
</div>

<div class="admin-columns">
  <section class="panel">
    <div class="panel__head">
      <h2>Most Viewed Recipes</h2>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/recipes.php') ?>">Manage Recipes</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Recipe</th><th>Category</th><th>Views</th><th>Likes</th></tr></thead>
        <tbody>
          <?php foreach ($topRecipes as $r): ?>
          <tr>
            <td><a href="<?= url('recipe.php?id=' . (int) $r['id']) ?>" target="_blank" rel="noopener"><?= e($r['title']) ?></a></td>
            <td><?= e($r['category']) ?></td>
            <td><?= number_format((int) $r['views']) ?></td>
            <td><?= number_format((int) $r['likes']) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$topRecipes): ?><tr><td colspan="4" class="muted">No recipes yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel">
    <div class="panel__head">
      <h2>Latest Bookings</h2>
      <a class="btn btn--ghost btn--sm" href="<?= url('admin/bookings.php') ?>">View All</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Customer</th><th>Service</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentBookings as $b): ?>
          <tr>
            <td><?= e($b['username'] ?? 'Deleted user') ?></td>
            <td><?= e($b['service_title'] ?? 'Service removed') ?></td>
            <td><?= e(date('M j, Y', strtotime($b['booking_date']))) ?><br><span class="muted table-note"><?= e($b['time_slot']) ?></span></td>
            <td><span class="status-badge status-badge--<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$recentBookings): ?><tr><td colspan="4" class="muted">No bookings yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<section class="panel">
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
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
