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
    $do = input_str($_POST['do'] ?? '');

    if ($do === 'book') {
        $serviceId = (int) input_str($_POST['service_id'] ?? 0);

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

        $date  = trim(input_str($_POST['booking_date'] ?? ''));
        $slot  = trim(input_str($_POST['time_slot'] ?? ''));
        $notes = trim(input_str($_POST['notes'] ?? ''));

        $failBook = function (string $message) use ($backTo, $date, $slot, $notes): void {
            form_stash_set('service_booking', ['booking_date' => $date, 'time_slot' => $slot, 'notes' => $notes]);
            flash_set('error', $message);
            redirect($backTo);
        };

        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date || $dateObj < $today || $dateObj > $maxDate) {
            $failBook('Please choose a valid booking date (today or within the next 12 months).');
        }
        if (!in_array($slot, SERVICE_TIME_SLOTS, true)) {
            $failBook('Please choose a preferred time slot.');
        }
        if (mb_strlen($notes) > 1000) {
            $failBook('Please keep your notes under 1000 characters.');
        }

        // Serialize concurrent booking requests for the same member (double-click
        // proof): lock their users row for the duplicate check + insert.
        db()->begin_transaction();
        try {
            db_one('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
            $duplicate = db_val(
                "SELECT id FROM service_bookings
                 WHERE service_id = ? AND user_id = ? AND booking_date = ? AND time_slot = ?
                   AND status IN ('pending', 'confirmed') LIMIT 1",
                [$serviceId, $user['id'], $date, $slot]
            );
            if ($duplicate) {
                db()->commit();
                $failBook('You already have a booking for this service in that time slot.');
            }

            db_insert(
                'INSERT INTO service_bookings (service_id, user_id, booking_date, time_slot, notes, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, "pending", NOW(), NOW())',
                [$serviceId, $user['id'], $date, $slot, $notes]
            );
            db()->commit();
        } catch (Throwable $e) {
            db()->rollback();
            throw $e;
        }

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
        redirect(url('services.php#my-bookings'));
    }

    if ($do === 'cancel') {
        if (!$user) {
            flash_set('error', 'Please sign in to manage your bookings.');
            redirect(url('sign.php?next=' . urlencode(url('services.php'))));
        }
        $bookingId = (int) input_str($_POST['booking_id'] ?? 0);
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

$q = trim(input_str($_GET['q'] ?? ''));

$bookId = (int) input_str($_GET['book'] ?? 0);
if ($bookId > 0 && !$user && $ready) {
    flash_set('error', 'Please sign in to book a service.');
    redirect(url('sign.php?next=' . urlencode(url('services.php?book=' . $bookId))));
}

$bookingService = null;
if ($bookId > 0 && $user && $ready) {
    $bookingService = db_one('SELECT * FROM services WHERE id = ? AND is_active = 1', [$bookId]);
    if (!$bookingService) {
        flash_set('error', 'That service is no longer available for booking.');
        redirect(url('services.php'));
    }
}

$services = [];
$serviceCount = 0;
if ($ready) {
    $serviceCount = (int) db_val('SELECT COUNT(*) FROM services WHERE is_active = 1');
    if ($q !== '') {
        $like = '%' . like_escape($q) . '%';
        $services = db_all(
            "SELECT * FROM services WHERE is_active = 1
               AND (title LIKE ? ESCAPE '!' OR provider LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')
             ORDER BY id ASC",
            [$like, $like, $like]
        );
    } else {
        $services = db_all('SELECT * FROM services WHERE is_active = 1 ORDER BY id ASC');
    }
}

$myBookings = ($user && $ready) ? user_service_bookings((int) $user['id']) : [];
$counts     = booking_counts($myBookings);
$bkOld      = form_stash_get('service_booking');

$pageTitle = 'Services';
$activeNav = 'services';
require __DIR__ . '/includes/header.php';
?>

<div class="page">
  <div class="container">

    <!-- ============ Page intro ============ -->
    <div class="section-head">
      <span class="eyebrow">What we offer</span>
      <h2>Our Services</h2>
      <p><?php if ($q !== ''): ?><?= count($services) ?> service<?= count($services) === 1 ? '' : 's' ?> match your search<?php else: ?><?= $serviceCount ?> service<?= $serviceCount === 1 ? '' : 's' ?> available — search, compare and book the one that suits you<?php endif; ?>.</p>
    </div>

    <!-- ============ Booking panel ============ -->
    <?php if ($bookingService): ?>
      <section class="booking-panel" id="booking" aria-labelledby="booking-title">
        <div class="booking-panel__service">
          <div class="booking-panel__media<?= trim((string) $bookingService['image']) === '' ? ' booking-panel__media--icon' : '' ?>">
            <?php if (trim((string) $bookingService['image']) !== ''): ?>
              <img src="<?= e(image_url($bookingService['image'])) ?>"<?= image_srcset($bookingService['image']) ?>
                   sizes="(max-width: 991px) 92vw, 440px" alt="<?= e($bookingService['title']) ?>"
                   width="640" height="360" fetchpriority="high" decoding="async">
            <?php else: ?>
              <i class="fa-solid <?= e(service_icon($bookingService['icon'])) ?>" aria-hidden="true"></i>
            <?php endif; ?>
          </div>
          <span class="eyebrow">Book a service</span>
          <h2 id="booking-title"><?= e($bookingService['title']) ?></h2>
          <?php if (trim((string) $bookingService['description']) !== ''): ?>
            <p class="booking-panel__desc"><?= nl2br(e($bookingService['description'])) ?></p>
          <?php endif; ?>
          <ul class="service-tile__meta">
            <?php if ($bookingService['duration'] !== ''): ?>
              <li><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= e($bookingService['duration']) ?></li>
            <?php endif; ?>
            <?php if ($bookingService['provider'] !== ''): ?>
              <li><i class="fa-solid fa-building" aria-hidden="true"></i> <?= e($bookingService['provider']) ?></li>
            <?php endif; ?>
            <?php if ($bookingService['payment_method'] !== ''): ?>
              <li><i class="fa-regular fa-credit-card" aria-hidden="true"></i> <?= e($bookingService['payment_method']) ?></li>
            <?php endif; ?>
          </ul>
          <div class="booking-panel__foot">
            <span class="service-tile__price"><?= e(format_price($bookingService['price'])) ?></span>
            <a class="btn btn--ghost btn--sm" href="<?= url('services.php') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All Services</a>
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
                     min="<?= e($today->format('Y-m-d')) ?>" max="<?= e($maxDate->format('Y-m-d')) ?>"
                     value="<?= e($bkOld['booking_date'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label for="bk-slot">Time slot *</label>
              <select id="bk-slot" name="time_slot" required>
                <option value="" disabled<?= empty($bkOld['time_slot']) ? ' selected' : '' ?>>Choose a time…</option>
                <?php foreach (SERVICE_TIME_SLOTS as $slot): ?>
                  <option value="<?= e($slot) ?>"<?= ($bkOld['time_slot'] ?? '') === $slot ? ' selected' : '' ?>><?= e($slot) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="bk-notes">Notes (optional)</label>
            <textarea id="bk-notes" name="notes" maxlength="1000" rows="4"
                      placeholder="Tell us about your event, number of guests, or anything else we should know."><?= e($bkOld['notes'] ?? '') ?></textarea>
          </div>

          <p class="form-hint booking-form__as">
            Booking as <strong><?= e($user['username']) ?></strong> (<?= e($user['email']) ?>).
            We will confirm your request by email after review.
          </p>
          <button type="submit" class="btn btn--primary btn--block"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Request Booking</button>
        </form>
      </section>
    <?php endif; ?>

    <!-- ============ Search toolbar ============ -->
    <form class="toolbar" method="GET" action="<?= url('services.php') ?>" role="search">
      <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search services or providers&hellip;" aria-label="Search services">
      </div>
      <button type="submit" class="btn btn--primary">Apply</button>
      <?php if ($q !== ''): ?>
        <a class="btn btn--ghost" href="<?= url('services.php') ?>">Reset</a>
      <?php endif; ?>
    </form>

    <!-- ============ Services grid ============ -->
    <?php if ($services): ?>
      <?php
        // Fixed tracks keep every tile the same width and rows aligned.
        // 2 or 4 services fill a 2-up grid evenly; a single service is
        // centered at a readable width; anything else runs 3-up.
        $tileCount = count($services);
        $gridClass = $tileCount === 1 ? ' services-grid--single'
          : (in_array($tileCount, [2, 4], true) ? ' services-grid--two' : '');
      ?>
      <div class="services-grid<?= $gridClass ?>" id="services-list">
        <?php foreach ($services as $s): ?>
          <?php $selected = $bookingService && (int) $bookingService['id'] === (int) $s['id']; ?>
          <article class="service-tile reveal<?= $selected ? ' is-selected' : '' ?>">
            <div class="service-tile__media<?= trim((string) $s['image']) === '' ? ' service-tile__media--icon' : '' ?>">
              <?php if (trim((string) $s['image']) !== ''): ?>
                <img src="<?= e(image_url($s['image'])) ?>"<?= image_srcset($s['image']) ?>
                     sizes="(max-width: 700px) 92vw, (max-width: 1040px) 46vw, 370px"
                     alt="<?= e($s['title']) ?>" width="640" height="480" loading="lazy" decoding="async">
              <?php else: ?>
                <i class="fa-solid <?= e(service_icon($s['icon'])) ?>" aria-hidden="true"></i>
              <?php endif; ?>
              <?php if ($s['duration'] !== ''): ?>
                <span class="service-tile__badge"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= e($s['duration']) ?></span>
              <?php endif; ?>
            </div>
            <div class="service-tile__body">
              <h3><?= e($s['title']) ?></h3>
              <?php if (trim((string) $s['description']) !== ''): ?>
                <p class="service-tile__desc"><?= e($s['description']) ?></p>
              <?php endif; ?>
              <ul class="service-tile__meta">
                <?php if ($s['provider'] !== ''): ?>
                  <li><i class="fa-solid fa-building" aria-hidden="true"></i> <?= e($s['provider']) ?></li>
                <?php endif; ?>
                <?php if ($s['payment_method'] !== ''): ?>
                  <li><i class="fa-regular fa-credit-card" aria-hidden="true"></i> <?= e($s['payment_method']) ?></li>
                <?php endif; ?>
              </ul>
              <div class="service-tile__footer">
                <span class="service-tile__price"><?= e(format_price($s['price'])) ?></span>
                <?php if ($user && $selected): ?>
                  <a class="btn btn--primary btn--sm" href="#booking">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Selected
                  </a>
                <?php elseif ($user): ?>
                  <a class="btn btn--primary btn--sm" href="<?= url('services.php?book=' . (int) $s['id']) ?>#booking">
                    <i class="fa-regular fa-calendar-plus" aria-hidden="true"></i> Book Now
                  </a>
                <?php else: ?>
                  <a class="btn btn--primary btn--sm" href="<?= url('sign.php?next=' . urlencode(url('services.php?book=' . (int) $s['id']))) ?>">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Sign In to Book
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <span class="empty-state__icon" aria-hidden="true"><i class="fa-solid fa-bell-concierge"></i></span>
        <h3><?= $q !== '' ? 'No services match your search' : 'No services listed yet' ?></h3>
        <p><?= $q !== '' ? 'Try a different search term or clear the search.' : 'No services are listed right now. Please check back soon.' ?></p>
        <?php if ($q !== ''): ?>
          <a class="btn btn--ghost" href="<?= url('services.php') ?>">Clear Search</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- ============ Member bookings / guest call-to-action ============ -->
    <?php if ($user): ?>
      <section class="services-bookings" id="my-bookings" aria-labelledby="my-bookings-title">
        <div class="services-section-head">
          <div class="panel-heading">
            <span class="panel-icon" aria-hidden="true"><i class="fa-regular fa-calendar-check"></i></span>
            <div>
              <span class="eyebrow">Your requests</span>
              <h2 id="my-bookings-title">My Bookings</h2>
              <p class="muted">
                <?= $counts['total'] ?> booking<?= $counts['total'] === 1 ? '' : 's' ?> &middot;
                <?= $counts['active'] ?> active &middot; <?= $counts['completed'] ?> completed
              </p>
            </div>
          </div>
          <a class="btn btn--ghost btn--sm" href="<?= url('profile.php#bookings') ?>"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Manage in Profile</a>
        </div>

        <?php if ($myBookings): ?>
          <div class="booking-cards">
            <?php foreach ($myBookings as $booking): ?>
              <?php $bookingAction = url('services.php#my-bookings'); include __DIR__ . '/includes/booking-card.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <span class="empty-state__icon" aria-hidden="true"><i class="fa-regular fa-calendar"></i></span>
            <h3>Nothing booked yet</h3>
            <p>You haven't booked any services yet. Pick one above and we'll take care of the rest.</p>
          </div>
        <?php endif; ?>
      </section>
    <?php else: ?>
      <section class="services-cta" aria-labelledby="services-cta-title">
        <div class="services-cta__icon" aria-hidden="true"><i class="fa-regular fa-calendar-check"></i></div>
        <div class="services-cta__text">
          <span class="eyebrow">Ready when you are</span>
          <h2 id="services-cta-title">Want to book a service?</h2>
          <p class="muted">Sign in or create a free account to reserve a date and time — it only takes a minute.</p>
        </div>
        <div class="services-cta__actions">
          <a class="btn btn--primary" href="<?= url('sign.php?next=' . urlencode(url('services.php'))) ?>">Sign In</a>
          <a class="btn btn--ghost" href="<?= url('sign.php?mode=signup&next=' . urlencode(url('services.php'))) ?>">Create Account</a>
        </div>
      </section>
    <?php endif; ?>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
