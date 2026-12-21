<?php
/**
 * Member profile dashboard — view/update account details, change password,
 * review service bookings and cancel them.
 */
require __DIR__ . '/includes/bootstrap.php';

$user  = require_login();
$ready = content_tables_ready();

/* ----------------------------- Actions ----------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = $_POST['do'] ?? '';

    if ($do === 'update_info') {
        $result = update_user_profile(
            (int) $user['id'],
            $_POST['username'] ?? '',
            $_POST['email'] ?? ''
        );
        if ($result['ok']) {
            flash_set('success', 'Your profile details have been updated.');
        } else {
            flash_set('error', $result['error']);
        }
        redirect(url('profile.php'));
    }

    if ($do === 'change_password') {
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if ($new !== $confirm) {
            flash_set('error', 'The new password and its confirmation do not match.');
            redirect(url('profile.php#password'));
        }
        $result = change_user_password((int) $user['id'], $_POST['current_password'] ?? '', $new);
        if ($result['ok']) {
            flash_set('success', 'Your password has been changed.');
        } else {
            flash_set('error', $result['error']);
        }
        redirect(url('profile.php#password'));
    }

    if ($do === 'cancel') {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $result = $ready
            ? cancel_service_booking($bookingId, (int) $user['id'])
            : ['ok' => false, 'error' => 'Booking is not available until the database upgrade has been run.'];
        if ($result['ok']) {
            flash_set('success', 'Your booking has been cancelled.');
        } else {
            flash_set('error', $result['error']);
        }
        redirect(url('profile.php#bookings'));
    }

    if ($do === 'reschedule') {
        $result = $ready
            ? reschedule_service_booking(
                (int) ($_POST['booking_id'] ?? 0),
                (int) $user['id'],
                trim($_POST['booking_date'] ?? ''),
                trim($_POST['time_slot'] ?? ''),
                trim($_POST['notes'] ?? '')
            )
            : ['ok' => false, 'error' => 'Booking is not available until the database upgrade has been run.'];
        if ($result['ok']) {
            flash_set('success', 'Your booking date has been updated. It is pending administrator approval.');
        } else {
            flash_set('error', $result['error']);
        }
        redirect(url('profile.php#bookings'));
    }

    redirect(url('profile.php'));
}

/* ----------------------------- Read data ----------------------------- */

$myBookings = $ready ? db_all(
    'SELECT b.*, s.title AS service_title, s.icon AS service_icon, s.image AS service_image,
            s.provider AS service_provider, s.price AS service_price,
            s.duration AS service_duration, s.payment_method AS service_payment
     FROM service_bookings b
     LEFT JOIN services s ON s.id = b.service_id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC',
    [$user['id']]
) : [];

$likedCount = $ready
    ? (int) db_val('SELECT COUNT(*) FROM recipe_likes WHERE user_id = ?', [$user['id']])
    : 0;

$activeBookings = 0;
$completedBookings = 0;
foreach ($myBookings as $b) {
    if (in_array($b['status'], ['pending', 'confirmed'], true)) {
        $activeBookings++;
    } elseif ($b['status'] === 'completed') {
        $completedBookings++;
    }
}
$initial = mb_strtoupper(mb_substr($user['username'], 0, 1));
$totalBookings = count($myBookings);

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="page profile-page">
  <div class="container">

    <!-- ============ Profile header ============ -->
    <header class="profile-hero">
      <div class="profile-hero__identity">
        <div class="profile-avatar" aria-hidden="true"><?= e($initial) ?></div>
        <div class="profile-hero__text">
          <span class="eyebrow">My Profile</span>
          <h1><?= e($user['username']) ?></h1>
          <p class="profile-hero__meta">
            <span><i class="fa-regular fa-envelope"></i> <?= e($user['email']) ?></span>
            <span class="status-badge status-badge--<?= $user['role'] === 'admin' ? 'completed' : 'confirmed' ?>">
              <?= $user['role'] === 'admin' ? 'Administrator' : 'Member' ?>
            </span>
            <span><i class="fa-regular fa-calendar"></i> Member since <?= e(date('F Y', strtotime($user['created_at'] ?: 'now'))) ?></span>
          </p>
        </div>
      </div>

      <div class="profile-hero__side">
        <div class="profile-stats">
          <div class="profile-stat"><b><?= $totalBookings ?></b><span>Bookings</span></div>
          <div class="profile-stat"><b><?= $activeBookings ?></b><span>Active</span></div>
          <div class="profile-stat"><b><?= $likedCount ?></b><span>Loved</span></div>
        </div>
        <div class="profile-hero__actions">
          <a class="btn btn--primary btn--sm" href="<?= url('services.php') ?>"><i class="fa-regular fa-calendar-plus"></i> Book a Service</a>
          <a class="btn btn--ghost btn--sm" href="<?= url('welcome.php') ?>"><i class="fa-solid fa-kitchen-set"></i> My Kitchen</a>
          <?php if ($user['role'] === 'admin'): ?>
            <a class="btn btn--ghost btn--sm" href="<?= url('admin/index.php') ?>"><i class="fa-solid fa-gauge-high"></i> Admin</a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <div class="profile-grid">

      <!-- ============ Service bookings ============ -->
      <div class="profile-col profile-col--main">
        <section class="profile-panel" id="bookings">
          <div class="profile-panel__head">
            <div>
              <span class="eyebrow">Services</span>
              <h2>My Service Bookings</h2>
              <p class="profile-panel__sub">
                <?= $totalBookings ?> booking<?= $totalBookings === 1 ? '' : 's' ?> &middot;
                <?= $activeBookings ?> active &middot; <?= $completedBookings ?> completed
              </p>
            </div>
            <a class="btn btn--ghost btn--sm" href="<?= url('services.php') ?>"><i class="fa-solid fa-plus"></i> New Booking</a>
          </div>

          <?php if ($myBookings): ?>
            <div class="booking-cards">
              <?php foreach ($myBookings as $booking): ?>
                <?php $bookingAction = url('profile.php#bookings'); include __DIR__ . '/includes/booking-card.php'; ?>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <i class="fa-regular fa-calendar"></i>
              <p>You haven't booked any services yet.</p>
              <a class="btn btn--primary" href="<?= url('services.php') ?>">Explore Services</a>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <!-- ============ Account settings ============ -->
      <div class="profile-col profile-col--side">

        <section class="profile-panel profile-panel--settings" id="details">
          <div class="profile-panel__head">
            <h2>Profile Details</h2>
          </div>
          <p class="profile-panel__sub" style="margin-bottom:1.1rem;">Update the name and email address linked to your account.</p>
          <form method="POST" action="<?= url('profile.php') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="update_info">
            <div class="form-group">
              <label for="p-username">Username</label>
              <input type="text" id="p-username" name="username" required minlength="3" maxlength="50"
                     value="<?= e($user['username']) ?>" autocomplete="username">
              <p class="form-hint">3–50 characters, visible to other foodies.</p>
            </div>
            <div class="form-group">
              <label for="p-email">Email address</label>
              <input type="email" id="p-email" name="email" required maxlength="200"
                     value="<?= e($user['email']) ?>" autocomplete="email">
            </div>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
          </form>
        </section>

        <section class="profile-panel profile-panel--settings" id="password">
          <div class="profile-panel__head">
            <h2>Change Password</h2>
          </div>
          <p class="profile-panel__sub" style="margin-bottom:1.1rem;">Choose a strong password of at least 8 characters.</p>
          <form method="POST" action="<?= url('profile.php') ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="change_password">
            <div class="form-group">
              <label for="p-current">Current password</label>
              <input type="password" id="p-current" name="current_password" required autocomplete="current-password">
            </div>
            <div class="form-group">
              <label for="p-new">New password</label>
              <input type="password" id="p-new" name="new_password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="form-group">
              <label for="p-confirm">Confirm new password</label>
              <input type="password" id="p-confirm" name="confirm_password" required minlength="8" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-lock"></i> Update Password</button>
          </form>
        </section>

      </div>
    </div>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
