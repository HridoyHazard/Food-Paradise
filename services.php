<?php
/**
 * Public Services page — lists what we offer and lets signed-in members book.
 * Guests are sent to sign in first and brought straight back to the booking form.
 */
require __DIR__ . '/includes/bootstrap.php';

$user  = current_user();
$ready = content_tables_ready();
$today = new DateTime('today');
$maxDate = (new DateTime('today'))->modify('+365 days');

/* ----------------------------- Booking / cancel ----------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $do = $_POST['do'] ?? '';

    if ($do === 'book') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);

        if (!$user) {
            flash_set('error', 'Please sign in to book a service.');
            redirect(url('sign.php?next=' . urlencode(url('services.php?book=' . $serviceId))));
        }
        if (!$ready) {
            flash_set('error', 'Booking is not available until the database upgrade has been run.');
            redirect(url('services.php'));
        }

        $backTo = url('services.php?book=' . $serviceId) . '#booking';

        $service = db_one('SELECT * FROM services WHERE id = ? AND is_active = 1', [$serviceId]);
        if (!$service) {
            flash_set('error', 'That service is no longer available for booking.');
            redirect(url('services.php'));
        }

        $date  = trim($_POST['booking_date'] ?? '');
        $slot  = trim($_POST['time_slot'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date || $dateObj < $today || $dateObj > $maxDate) {
            flash_set('error', 'Please choose a valid booking date (today or within the next 12 months).');
            redirect($backTo);
        }
        if (!in_array($slot, SERVICE_TIME_SLOTS, true)) {
            flash_set('error', 'Please choose a preferred time slot.');
            redirect($backTo);
        }
        if (mb_strlen($notes) > 1000) {
            flash_set('error', 'Please keep your notes under 1000 characters.');
            redirect($backTo);
        }

        $duplicate = db_val(
            "SELECT id FROM service_bookings
             WHERE service_id = ? AND user_id = ? AND booking_date = ? AND time_slot = ?
               AND status IN ('pending', 'confirmed') LIMIT 1",
            [$serviceId, $user['id'], $date, $slot]
        );
        if ($duplicate) {
            flash_set('error', 'You already have a booking for this service in that time slot.');
            redirect($backTo);
        }

        db_insert(
            'INSERT INTO service_bookings (service_id, user_id, booking_date, time_slot, notes, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, "pending", NOW(), NOW())',
            [$serviceId, $user['id'], $date, $slot, $notes]
        );

        flash_set('success', 'Booking request received for “' . $service['title'] . '” on '
            . $dateObj->format('D, M j, Y') . '. It stays pending until an administrator approves it.');
        redirect(url('services.php#my-bookings'));
    }

    if ($do === 'reschedule') {
        if (!$user) {
            flash_set('error', 'Please sign in to manage your bookings.');
            redirect(url('sign.php?next=' . urlencode(url('services.php'))));
        }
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
        redirect(url('services.php#my-bookings'));
    }

    if ($do === 'cancel') {
        if (!$user) {
            flash_set('error', 'Please sign in to manage your bookings.');
            redirect(url('sign.php?next=' . urlencode(url('services.php'))));
        }
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $result = $ready
            ? cancel_service_booking($bookingId, (int) $user['id'])
            : ['ok' => false, 'error' => 'Booking is not available until the database upgrade has been run.'];
        if ($result['ok']) {
            flash_set('success', 'Your booking has been cancelled.');
        } else {
            flash_set('error', $result['error']);
        }
        redirect(url('services.php#my-bookings'));
    }

    redirect(url('services.php'));
}

/* ----------------------------- Read data ----------------------------- */

$bookId = (int) ($_GET['book'] ?? 0);
if ($bookId > 0 && !$user && $ready) {
    flash_set('error', 'Please sign in to book a service.');
    redirect(url('sign.php?next=' . urlencode(url('services.php?book=' . $bookId))));
}

$services = $ready
    ? db_all('SELECT * FROM services WHERE is_active = 1 ORDER BY id ASC')
    : [];

$bookingService = null;
if ($bookId > 0 && $user && $ready) {
    $bookingService = db_one('SELECT * FROM services WHERE id = ? AND is_active = 1', [$bookId]);
    if (!$bookingService) {
        flash_set('error', 'That service is no longer available for booking.');
        redirect(url('services.php'));
    }
}

$myBookings = ($user && $ready)
    ? db_all(
        'SELECT b.*, s.title AS service_title, s.icon AS service_icon, s.image AS service_image,
                s.provider AS service_provider, s.price AS service_price,
                s.duration AS service_duration, s.payment_method AS service_payment
         FROM service_bookings b
         LEFT JOIN services s ON s.id = b.service_id
         WHERE b.user_id = ?
         ORDER BY b.created_at DESC',
        [$user['id']]
    )
    : [];

$totalBookings = count($myBookings);
$activeBookings = 0;
$completedBookings = 0;
foreach ($myBookings as $b) {
    if (in_array($b['status'], ['pending', 'confirmed'], true)) {
        $activeBookings++;
    } elseif ($b['status'] === 'completed') {
        $completedBookings++;
    }
}
$serviceCount = count($services);

$pageTitle = 'Services';
require __DIR__ . '/includes/header.php';
?>

<div class="page services-page">
  <div class="container">

    <!-- ============ Page intro ============ -->
    <div class="section-head services-intro">
      <span class="eyebrow">What we offer</span>
      <h1>Our Services</h1>
      <p>From food photography to hands-on cooking courses — explore what we do and book a service that suits you.</p>
      <div class="services-intro__actions">
        <?php if ($user): ?>
          <a class="pill" href="#services-list"><i class="fa-solid fa-bell-concierge"></i> <?= $serviceCount ?> service<?= $serviceCount === 1 ? '' : 's' ?></a>
          <a class="pill" href="#my-bookings"><i class="fa-regular fa-calendar-check"></i> My bookings (<?= $totalBookings ?>)</a>
        <?php else: ?>
          <a class="btn btn--primary btn--sm" href="<?= url('sign.php') ?>"><i class="fa-solid fa-right-to-bracket"></i> Sign In to Book</a>
          <a class="btn btn--ghost btn--sm" href="<?= url('sign.php?mode=signup') ?>">Create Account</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- ============ Booking panel ============ -->
    <?php if ($bookingService): ?>
      <section class="booking-panel" id="booking" aria-label="Book <?= e($bookingService['title']) ?>">
        <div class="booking-panel__service">
          <div class="booking-panel__media<?= trim((string) $bookingService['image']) === '' ? ' booking-panel__media--icon' : '' ?>">
            <?php if (trim((string) $bookingService['image']) !== ''): ?>
              <img src="<?= e(image_url($bookingService['image'])) ?>" alt="<?= e($bookingService['title']) ?>">
            <?php else: ?>
              <i class="fa-solid <?= e(service_icon($bookingService['icon'])) ?>" aria-hidden="true"></i>
            <?php endif; ?>
          </div>
          <span class="eyebrow">Book a service</span>
          <h2><?= e($bookingService['title']) ?></h2>
          <?php if (trim((string) $bookingService['description']) !== ''): ?>
            <p class="muted"><?= nl2br(e($bookingService['description'])) ?></p>
          <?php endif; ?>
          <ul class="service-tile__meta">
            <?php if ($bookingService['duration'] !== ''): ?>
              <li><i class="fa-regular fa-clock"></i> <?= e($bookingService['duration']) ?></li>
            <?php endif; ?>
            <?php if ($bookingService['provider'] !== ''): ?>
              <li><i class="fa-solid fa-building"></i> <?= e($bookingService['provider']) ?></li>
            <?php endif; ?>
            <?php if ($bookingService['payment_method'] !== ''): ?>
              <li><i class="fa-regular fa-credit-card"></i> <?= e($bookingService['payment_method']) ?></li>
            <?php endif; ?>
          </ul>
          <div class="booking-panel__foot">
            <span class="service-tile__price"><?= e(format_price($bookingService['price'])) ?></span>
            <a class="btn btn--ghost btn--sm" href="<?= url('services.php') ?>"><i class="fa-solid fa-arrow-left"></i> All Services</a>
          </div>
        </div>

        <form class="booking-form" method="POST" action="<?= url('services.php') ?>#booking">
          <?= csrf_field() ?>
          <input type="hidden" name="do" value="book">
          <input type="hidden" name="service_id" value="<?= (int) $bookingService['id'] ?>">

          <h3>Request your booking</h3>
          <p class="form-hint">Pick a date and time that works for you. Your request stays pending until an administrator approves it.</p>

          <div class="form-cols">
            <div class="form-group">
              <label for="bk-date">Preferred date *</label>
              <input type="date" id="bk-date" name="booking_date" required
                     min="<?= e($today->format('Y-m-d')) ?>" max="<?= e($maxDate->format('Y-m-d')) ?>">
            </div>
            <div class="form-group">
              <label for="bk-slot">Time slot *</label>
              <select id="bk-slot" name="time_slot" required>
                <option value="" disabled selected>Choose a time…</option>
                <?php foreach (SERVICE_TIME_SLOTS as $slot): ?>
                  <option value="<?= e($slot) ?>"><?= e($slot) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="bk-notes">Notes (optional)</label>
            <textarea id="bk-notes" name="notes" maxlength="1000" rows="4"
                      placeholder="Tell us about your event, number of guests, or anything else we should know."></textarea>
          </div>

          <p class="form-hint booking-form__as">
            Booking as <strong><?= e($user['username']) ?></strong> (<?= e($user['email']) ?>).
            We will confirm your request by email after review.
          </p>
          <button type="submit" class="btn btn--primary"><i class="fa-regular fa-calendar-check"></i> Request Booking</button>
        </form>
      </section>
    <?php endif; ?>

    <!-- ============ Services grid ============ -->
    <section id="services-list" aria-label="Available services">
      <?php if ($services): ?>
        <div class="services-grid">
          <?php foreach ($services as $s): ?>
            <article class="service-tile">
              <div class="service-tile__media<?= trim((string) $s['image']) === '' ? ' service-tile__media--icon' : '' ?>">
                <?php if (trim((string) $s['image']) !== ''): ?>
                  <img src="<?= e(image_url($s['image'])) ?>" alt="<?= e($s['title']) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <i class="fa-solid <?= e(service_icon($s['icon'])) ?>" aria-hidden="true"></i>
                <?php endif; ?>
                <?php if ($s['duration'] !== ''): ?>
                  <span class="service-tile__badge"><i class="fa-regular fa-clock"></i> <?= e($s['duration']) ?></span>
                <?php endif; ?>
              </div>
              <div class="service-tile__body">
                <h3><?= e($s['title']) ?></h3>
                <?php if (trim((string) $s['description']) !== ''): ?>
                  <p class="service-tile__desc"><?= nl2br(e($s['description'])) ?></p>
                <?php endif; ?>
                <ul class="service-tile__meta">
                  <?php if ($s['provider'] !== ''): ?>
                    <li><i class="fa-solid fa-building"></i> <?= e($s['provider']) ?></li>
                  <?php endif; ?>
                  <?php if ($s['payment_method'] !== ''): ?>
                    <li><i class="fa-regular fa-credit-card"></i> <?= e($s['payment_method']) ?></li>
                  <?php endif; ?>
                </ul>
                <div class="service-tile__footer">
                  <span class="service-tile__price"><?= e(format_price($s['price'])) ?></span>
                  <?php if ($user): ?>
                    <a class="btn btn--primary btn--sm" href="<?= url('services.php?book=' . (int) $s['id']) ?>#booking">
                      <i class="fa-regular fa-calendar-plus"></i> Book Now
                    </a>
                  <?php else: ?>
                    <a class="btn btn--primary btn--sm" href="<?= url('sign.php?next=' . urlencode(url('services.php?book=' . (int) $s['id']))) ?>">
                      <i class="fa-solid fa-right-to-bracket"></i> Sign In to Book
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <i class="fa-solid fa-bell-concierge"></i>
          <p>No services are listed right now. Please check back soon.</p>
        </div>
      <?php endif; ?>
    </section>

    <!-- ============ Member bookings / guest call-to-action ============ -->
    <?php if ($user): ?>
      <section class="services-bookings" id="my-bookings">
        <div class="services-section-head">
          <div>
            <span class="eyebrow">Your requests</span>
            <h2>My Bookings</h2>
            <p class="muted">
              <?= $totalBookings ?> booking<?= $totalBookings === 1 ? '' : 's' ?> &middot;
              <?= $activeBookings ?> active &middot; <?= $completedBookings ?> completed
            </p>
          </div>
          <a class="btn btn--ghost btn--sm" href="<?= url('profile.php#bookings') ?>"><i class="fa-solid fa-id-card"></i> Manage in Profile</a>
        </div>

        <?php if ($myBookings): ?>
          <div class="booking-cards">
            <?php foreach ($myBookings as $booking): ?>
              <?php $bookingAction = url('services.php#my-bookings'); include __DIR__ . '/includes/booking-card.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <i class="fa-regular fa-calendar"></i>
            <p>You haven't booked any services yet. Pick one above and we'll take care of the rest.</p>
          </div>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <section class="services-cta">
        <div class="services-cta__icon" aria-hidden="true"><i class="fa-regular fa-calendar-check"></i></div>
        <div class="services-cta__text">
          <span class="eyebrow">Ready when you are</span>
          <h2>Want to book a service?</h2>
          <p class="muted">Sign in or create a free account to reserve a date and time — it only takes a minute.</p>
        </div>
        <div class="services-cta__actions">
          <a class="btn btn--primary" href="<?= url('sign.php') ?>">Sign In</a>
          <a class="btn btn--ghost" href="<?= url('sign.php?mode=signup') ?>">Create Account</a>
        </div>
      </section>
    <?php endif; ?>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
