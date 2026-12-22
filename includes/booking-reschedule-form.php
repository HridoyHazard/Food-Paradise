<?php
/**
 * Inline "change date / time" form for one of a member's bookings.
 * Expects: $booking (booking row) and $rescheduleAction (form action URL, incl. anchor).
 */
$rsToday = new DateTime('today');
$rsMax   = (new DateTime('today'))->modify('+365 days');
$rsId    = 'rs-' . (int) $booking['id'];
?>
<details class="reschedule-box">
  <summary>
    <i class="fa-regular fa-calendar" aria-hidden="true"></i> Change date / time
    <i class="fa-solid fa-chevron-down reschedule-box__chevron" aria-hidden="true"></i>
  </summary>
  <form method="POST" action="<?= e($rescheduleAction) ?>" class="reschedule-form">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="reschedule">
    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
    <div class="form-cols">
      <div class="form-group">
        <label for="<?= e($rsId) ?>-date">New date *</label>
        <input type="date" id="<?= e($rsId) ?>-date" name="booking_date" required
               min="<?= e($rsToday->format('Y-m-d')) ?>" max="<?= e($rsMax->format('Y-m-d')) ?>"
               value="<?= e($booking['booking_date']) ?>">
      </div>
      <div class="form-group">
        <label for="<?= e($rsId) ?>-slot">New time slot *</label>
        <select id="<?= e($rsId) ?>-slot" name="time_slot" required>
          <?php foreach (SERVICE_TIME_SLOTS as $slot): ?>
            <option value="<?= e($slot) ?>" <?= $booking['time_slot'] === $slot ? 'selected' : '' ?>><?= e($slot) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label for="<?= e($rsId) ?>-notes">Notes</label>
      <textarea id="<?= e($rsId) ?>-notes" name="notes" maxlength="1000" rows="2"><?= e($booking['notes'] ?? '') ?></textarea>
    </div>
    <p class="form-hint reschedule-form__hint">
      <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
      After you submit the new date, this booking goes back to <strong>Pending</strong> until an administrator approves it.
    </p>
    <button type="submit" class="btn btn--primary btn--sm"><i class="fa-regular fa-paper-plane" aria-hidden="true"></i> Submit for Approval</button>
  </form>
</details>
