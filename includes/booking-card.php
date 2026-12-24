<?php
/**
 * Reusable booking card for a member's service booking.
 * Expects: $booking       — booking row joined with service_* fields
 *          $bookingAction — form action URL including anchor (e.g. profile.php#bookings)
 */
$canChange    = in_array($booking['status'], ['pending', 'confirmed'], true);
$serviceTitle = $booking['service_title'] ?? 'Service no longer available';
?>
<article class="booking-card">
  <div class="booking-card__top">
    <?php if (trim((string) ($booking['service_image'] ?? '')) !== ''): ?>
      <img class="booking-card__thumb" src="<?= e(image_url($booking['service_image'])) ?>"<?= image_srcset($booking['service_image']) ?>
           sizes="76px" alt="<?= e($serviceTitle) ?>" width="76" height="76" loading="lazy" decoding="async">
    <?php else: ?>
      <span class="booking-card__thumb booking-card__thumb--icon" aria-hidden="true">
        <i class="fa-solid <?= e(service_icon($booking['service_icon'] ?? '')) ?>"></i>
      </span>
    <?php endif; ?>

    <div class="booking-card__info">
      <div class="booking-card__head">
        <h3><?= e($serviceTitle) ?></h3>
        <span class="status-badge status-badge--<?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span>
      </div>
      <ul class="booking-card__meta">
        <li><i class="fa-solid fa-tag" aria-hidden="true"></i> <?= e(format_price($booking['service_price'] ?? 0)) ?></li>
        <?php if (!empty($booking['service_duration'])): ?>
          <li><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= e($booking['service_duration']) ?></li>
        <?php endif; ?>
        <?php if (!empty($booking['service_provider'])): ?>
          <li><i class="fa-solid fa-building" aria-hidden="true"></i> <?= e($booking['service_provider']) ?></li>
        <?php endif; ?>
        <?php if (!empty($booking['service_payment'])): ?>
          <li><i class="fa-regular fa-credit-card" aria-hidden="true"></i> <?= e($booking['service_payment']) ?></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>

  <div class="booking-card__schedule">
    <div class="schedule-tile">
      <i class="fa-regular fa-calendar" aria-hidden="true"></i>
      <div><span>Date</span><b><?= e(date('D, M j, Y', strtotime($booking['booking_date']))) ?></b></div>
    </div>
    <div class="schedule-tile">
      <i class="fa-regular fa-clock" aria-hidden="true"></i>
      <div><span>Time slot</span><b><?= e($booking['time_slot']) ?></b></div>
    </div>
  </div>

  <?php if (!empty($booking['notes'])): ?>
    <p class="booking-card__notes"><strong>Notes:</strong> <?= nl2br(e($booking['notes'])) ?></p>
  <?php endif; ?>

  <div class="booking-card__foot">
    <p class="booking-card__stamps">
      <i class="fa-regular fa-paper-plane" aria-hidden="true"></i>
      Requested <?= e(date('M j, Y H:i', strtotime($booking['created_at']))) ?>
      <?php if (!empty($booking['rescheduled_at'])): ?>
        <span class="booking-card__rescheduled"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Rescheduled <?= e(date('M j, Y H:i', strtotime($booking['rescheduled_at']))) ?></span>
      <?php endif; ?>
    </p>
    <?php if ($canChange): ?>
      <?php $rescheduleAction = $bookingAction; include __DIR__ . '/booking-reschedule-form.php'; ?>
      <form method="POST" action="<?= e($bookingAction) ?>" class="booking-card__cancel"
            data-confirm="Cancel your booking for “<?= e($serviceTitle) ?>”?">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="cancel">
        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
        <button type="submit" class="btn btn--ghost btn--sm"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Cancel booking</button>
      </form>
    <?php endif; ?>
  </div>
</article>
