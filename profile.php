<?php
/**
 * Member profile dashboard — view/update account details, change password,
 * review service bookings, reschedule or cancel them.
 */
require __DIR__ . '/includes/bootstrap.php';

$user  = require_login();
$ready = content_tables_ready();

/* ----------------------------- Actions ----------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = input_str($_POST['do'] ?? '');

    if ($do === 'update_info') {
        $newUsername = input_str($_POST['username'] ?? '');
        $newEmail    = input_str($_POST['email'] ?? '');
        $result = update_user_profile(
            (int) $user['id'],
            $newUsername,
            $newEmail
        );
        if ($result['ok']) {
            flash_set('success', 'Your profile details have been updated.');
        } else {
            form_stash_set('profile_details', ['username' => $newUsername, 'email' => $newEmail]);
            flash_set('error', $result['error']);
        }
        redirect(url('profile.php'));
    }

    if ($do === 'change_password') {
        $new     = input_str($_POST['new_password'] ?? '');
        $confirm = input_str($_POST['confirm_password'] ?? '');
        if ($new !== $confirm) {
            flash_set('error', 'The new password and its confirmation do not match.');
            redirect(url('profile.php#password'));
        }
        $result = change_user_password((int) $user['id'], input_str($_POST['current_password'] ?? ''), $new);
        if ($result['ok']) {
            flash_set('success', 'Your password has been changed.');
        } else {
            flash_set('error', $result['error']);
        }
        redirect(url('profile.php#password'));
    }

    if ($do === 'cancel') {
        $bookingId = (int) input_str($_POST['booking_id'] ?? 0);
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
                (int) input_str($_POST['booking_id'] ?? 0),
                (int) $user['id'],
                trim(input_str($_POST['booking_date'] ?? '')),
                trim(input_str($_POST['time_slot'] ?? '')),
                trim(input_str($_POST['notes'] ?? ''))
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

$myBookings = $ready ? user_service_bookings((int) $user['id']) : [];
$counts     = booking_counts($myBookings);
$likedCount = $ready
    ? (int) db_val('SELECT COUNT(*) FROM recipe_likes WHERE user_id = ?', [$user['id']])
    : 0;
$initial = mb_strtoupper(mb_substr($user['username'], 0, 1));
$isAdmin = $user['role'] === 'admin';
$memberSince = date('F Y', strtotime($user['created_at'] ?: 'now'));
$profileOld = form_stash_get('profile_details');

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="page profile-page">
  <div class="container">

    <!-- ============ Profile header ============ -->
    <header class="profile-hero">
      <div class="profile-hero__main">
        <div class="profile-avatar" aria-hidden="true"><?= e($initial) ?></div>
        <div class="profile-hero__text">
          <span class="eyebrow">My Profile</span>
          <div class="profile-hero__title">
            <h1><?= e($user['username']) ?></h1>
            <span class="status-badge status-badge--<?= $isAdmin ? 'completed' : 'confirmed' ?>">
              <?= $isAdmin ? 'Administrator' : 'Member' ?>
            </span>
          </div>
          <div class="profile-hero__meta">
            <span class="meta-chip"><i class="fa-regular fa-envelope" aria-hidden="true"></i> <?= e($user['email']) ?></span>
            <span class="meta-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> Member since <?= e($memberSince) ?></span>
          </div>
        </div>
      </div>

      <div class="profile-hero__actions">
        <a class="btn btn--primary btn--sm" href="<?= url('services.php') ?>"><i class="fa-regular fa-calendar-plus" aria-hidden="true"></i> Book a Service</a>
        <a class="btn btn--ghost btn--sm" href="<?= url('welcome.php') ?>"><i class="fa-solid fa-kitchen-set" aria-hidden="true"></i> My Kitchen</a>
        <?php if ($isAdmin): ?>
          <a class="btn btn--ghost btn--sm" href="<?= url('admin/index.php') ?>"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Admin</a>
        <?php endif; ?>
      </div>

      <div class="profile-stats" role="list">
        <div class="profile-stat" role="listitem">
          <span class="profile-stat__icon"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i></span>
          <div><b><?= $counts['total'] ?></b><span>Bookings</span></div>
        </div>
        <div class="profile-stat" role="listitem">
          <span class="profile-stat__icon profile-stat__icon--accent"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
          <div><b><?= $counts['active'] ?></b><span>Active</span></div>
        </div>
        <div class="profile-stat" role="listitem">
          <span class="profile-stat__icon profile-stat__icon--olive"><i class="fa-regular fa-circle-check" aria-hidden="true"></i></span>
          <div><b><?= $counts['completed'] ?></b><span>Completed</span></div>
        </div>
        <div class="profile-stat" role="listitem">
          <span class="profile-stat__icon profile-stat__icon--rose"><i class="fa-solid fa-heart" aria-hidden="true"></i></span>
          <div><b><?= $likedCount ?></b><span>Loved</span></div>
        </div>
      </div>
    </header>

    <nav class="profile-nav" aria-label="Profile sections">
      <a href="#bookings"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Bookings <span><?= $counts['total'] ?></span></a>
      <a href="#details"><i class="fa-regular fa-user" aria-hidden="true"></i> Account details</a>
      <a href="#password"><i class="fa-solid fa-lock" aria-hidden="true"></i> Password</a>
    </nav>

    <div class="profile-grid">

      <!-- ============ Service bookings (main column) ============ -->
      <div class="profile-col profile-col--main">
        <section class="profile-panel" id="bookings" aria-labelledby="bookings-title">
          <div class="profile-panel__head">
            <div class="panel-heading">
              <span class="panel-icon" aria-hidden="true"><i class="fa-regular fa-calendar-check"></i></span>
              <div>
                <span class="eyebrow">Services</span>
                <h2 id="bookings-title">My Service Bookings</h2>
                <p class="profile-panel__sub">
                  <?= $counts['total'] ?> booking<?= $counts['total'] === 1 ? '' : 's' ?> &middot;
                  <?= $counts['active'] ?> active &middot; <?= $counts['completed'] ?> completed
                </p>
              </div>
            </div>
            <a class="btn btn--ghost btn--sm" href="<?= url('services.php') ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> New Booking</a>
          </div>

          <?php if ($myBookings): ?>
            <div class="booking-cards">
              <?php foreach ($myBookings as $booking): ?>
                <?php $bookingAction = url('profile.php#bookings'); include __DIR__ . '/includes/booking-card.php'; ?>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <span class="empty-state__icon" aria-hidden="true"><i class="fa-regular fa-calendar"></i></span>
              <h3>No bookings yet</h3>
              <p>You haven't booked any services yet. Explore what we offer and reserve a date that works for you.</p>
              <a class="btn btn--primary" href="<?= url('services.php') ?>">Explore Services</a>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <!-- ============ Account settings (sidebar) ============ -->
      <aside class="profile-col profile-col--side" aria-label="Account settings">

        <span class="eyebrow profile-side__label">Account settings</span>

        <section class="profile-panel" id="details" aria-labelledby="details-title">
          <div class="profile-panel__head">
            <div class="panel-heading">
              <span class="panel-icon" aria-hidden="true"><i class="fa-regular fa-user"></i></span>
              <div>
                <h2 id="details-title">Profile Details</h2>
                <p class="profile-panel__sub">The name and email address linked to your account.</p>
              </div>
            </div>
          </div>
          <form method="POST" action="<?= url('profile.php') ?>" class="profile-form">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="update_info">
            <div class="form-group">
              <label for="p-username">Username</label>
              <input type="text" id="p-username" name="username" required minlength="3" maxlength="50"
                     pattern="[\p{L}\p{N}][\p{L}\p{N} ._\-]*" value="<?= e($profileOld['username'] ?? $user['username']) ?>"
                     autocomplete="username" aria-describedby="p-username-hint">
              <p class="form-hint" id="p-username-hint">3–50 characters: letters, numbers, spaces, dots, dashes or underscores.</p>
            </div>
            <div class="form-group">
              <label for="p-email">Email address</label>
              <input type="email" id="p-email" name="email" required maxlength="200"
                     value="<?= e($profileOld['email'] ?? $user['email']) ?>" autocomplete="email">
            </div>
            <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Changes</button>
          </form>
        </section>

        <section class="profile-panel" id="password" aria-labelledby="password-title">
          <div class="profile-panel__head">
            <div class="panel-heading">
              <span class="panel-icon" aria-hidden="true"><i class="fa-solid fa-lock"></i></span>
              <div>
                <h2 id="password-title">Change Password</h2>
                <p class="profile-panel__sub">Choose a strong password of at least 8 characters.</p>
              </div>
            </div>
          </div>
          <form method="POST" action="<?= url('profile.php') ?>" class="profile-form">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="change_password">
            <div class="form-group">
              <label for="p-current">Current password</label>
              <input type="password" id="p-current" name="current_password" required autocomplete="current-password">
            </div>
            <div class="form-group">
              <label for="p-new">New password</label>
              <input type="password" id="p-new" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="p-new-hint">
              <p class="form-hint" id="p-new-hint">Use at least 8 characters.</p>
            </div>
            <div class="form-group">
              <label for="p-confirm">Confirm new password</label>
              <input type="password" id="p-confirm" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-key" aria-hidden="true"></i> Update Password</button>
          </form>
        </section>

      </aside>
    </div>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
