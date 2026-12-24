<?php
/**
 * Food Paradise — shared helpers (escaping, flash messages, redirects, formatting).
 */

/** HTML-escape a value for safe output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Coerce a request value to a string. Non-scalar input (e.g. `?q[]=x`) becomes
 * an empty string instead of triggering a TypeError/warning deeper in the code.
 */
function input_str($value): string
{
    return is_scalar($value) ? (string) $value : '';
}

/** Send a Location header and stop. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Store a one-shot flash message for the next request. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Render and clear the pending flash message (safe HTML). */
function flash_render(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = $f['type'] === 'error' ? 'error' : 'success';
    return '<div class="alert alert--' . $type . '" role="alert">' . e($f['message'])
         . '<button type="button" class="alert__close" aria-label="Dismiss">&times;</button></div>';
}

/**
 * Stash submitted form values so a form can be re-filled after a
 * failed-validation redirect (the admin's typing is not lost).
 */
function form_stash_set(string $key, array $data): void
{
    $_SESSION['form_stash'][$key] = $data;
}

/** One-shot: pop the stashed form values for the given key (empty array if none). */
function form_stash_get(string $key): array
{
    if (empty($_SESSION['form_stash'][$key]) || !is_array($_SESSION['form_stash'][$key])) {
        return [];
    }
    $data = $_SESSION['form_stash'][$key];
    unset($_SESSION['form_stash'][$key]);
    return $data;
}

/** Build a URL that respects BASE_URL. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Cache-busted URL for a local static asset (CSS, JS, image). */
function asset_url(string $path): string
{
    $path = ltrim($path, '/');
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $version = is_file($file) ? (string) filemtime($file) : '';
    return url($path) . ($version !== '' ? '?v=' . $version : '');
}

/** Truncate a plain-text string on a word boundary. */
function excerpt(string $text, int $words = 24): string
{
    $parts = preg_split('/\s+/', trim($text));
    if (count($parts) <= $words) {
        return trim($text);
    }
    return implode(' ', array_slice($parts, 0, $words)) . '…';
}

/** Convert multi-line text (ingredients / steps) into an <ul>/<ol> list. */
function lines_to_list(string $text, bool $ordered = false): string
{
    $items = array_filter(
        array_map('trim', preg_split('/\r\n|\r|\n/', $text)),
        static function ($item) {
            return $item !== '';
        }
    );
    if (!$items) {
        return '<p class="muted">Not provided yet.</p>';
    }
    $tag = $ordered ? 'ol' : 'ul';
    $html = "<$tag class=\"recipe-list\">";
    foreach ($items as $item) {
        $html .= '<li>' . e($item) . '</li>';
    }
    return $html . "</$tag>";
}

/** Render a pagination control for the current query string. */
function paginate(int $total, int $perPage, int $page): string
{
    $pages = max(1, (int) ceil($total / $perPage));
    if ($pages <= 1) {
        return '';
    }
    $page = max(1, min($page, $pages));
    // Keep current filters in pagination links.
    $qs = array_filter($_GET, 'is_scalar'); // ignore malformed array query params
    unset($qs['page']);
    $make = function (int $p) use ($qs) {
        $qs['page'] = $p;
        return '?' . http_build_query($qs);
    };

    $html = '<nav class="pagination" aria-label="Pagination">';
    $html .= $page > 1
        ? '<a class="pagination__btn" href="' . e($make($page - 1)) . '" rel="prev">&larr; Prev</a>'
        : '<span class="pagination__btn is-disabled">&larr; Prev</span>';

    // Show first, last and a small window around the current page so the
    // control stays compact even with hundreds of pages.
    $shown = [1, $pages];
    for ($i = max(2, $page - 1); $i <= min($pages - 1, $page + 1); $i++) {
        $shown[] = $i;
    }
    $shown = array_values(array_unique($shown));
    sort($shown);
    $previous = 0;
    foreach ($shown as $i) {
        if ($previous && $i - $previous > 1) {
            $html .= '<span class="pagination__btn is-disabled" aria-hidden="true">&hellip;</span>';
        }
        $html .= $i === $page
            ? '<span class="pagination__btn is-active" aria-current="page">' . $i . '</span>'
            : '<a class="pagination__btn" href="' . e($make($i)) . '" aria-label="Page ' . $i . '">' . $i . '</a>';
        $previous = $i;
    }

    $html .= $page < $pages
        ? '<a class="pagination__btn" href="' . e($make($page + 1)) . '" rel="next">Next &rarr;</a>'
        : '<span class="pagination__btn is-disabled">Next &rarr;</span>';
    return $html . '</nav>';
}

/**
 * True once the content tables exist (i.e. upgrade.php has been run).
 * Lets pages render a friendly notice instead of a fatal error on a
 * not-yet-migrated installation.
 */
function content_tables_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        $found = (int) db_val(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name IN ('recipes', 'recipe_likes', 'gallery_items',
                                  'contact_messages', 'services', 'service_bookings')"
        );
        return $ready = ($found === 6);
    } catch (Throwable $e) {
        return $ready = false;
    }
}

/**
 * Resolve responsive WebP variants generated for a static or uploaded image.
 * Returns an empty string when no variants exist so templates stay simple.
 */
function image_srcset_list(?string $image): string
{
    $image = trim((string) $image);
    if ($image === '') {
        return '';
    }

    $candidates = [];
    if (preg_match('#^[A-Za-z0-9][A-Za-z0-9._\-]*$#', $image)) {
        $base = pathinfo($image, PATHINFO_FILENAME);
        foreach ([480, 960] as $width) {
            $file = UPLOAD_DIR . DIRECTORY_SEPARATOR . $base . '-' . $width . '.webp';
            if (is_file($file)) {
                $candidates[] = url(UPLOAD_URL . '/' . $base . '-' . $width . '.webp') . ' ' . $width . 'w';
            }
        }
    } elseif (preg_match('#^img/([\w.\-]+)$#', $image, $m)) {
        $base = pathinfo($m[1], PATHINFO_FILENAME);
        foreach ([480, 960] as $width) {
            $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'opt'
                . DIRECTORY_SEPARATOR . $base . '-' . $width . '.webp';
            if (is_file($file)) {
                $candidates[] = url('img/opt/' . $base . '-' . $width . '.webp') . ' ' . $width . 'w';
            }
        }
    }

    return implode(', ', $candidates);
}

/** HTML srcset attribute for an image (empty string when no variants exist). */
function image_srcset(?string $image): string
{
    $list = image_srcset_list($image);
    return $list !== '' ? ' srcset="' . e($list) . '"' : '';
}

/** URL of a generated static WebP variant, or the original as fallback. */
function optimized_static_image(string $path, int $width): string
{
    if (preg_match('#^img/([\w.\-]+)$#', $path, $m)) {
        $base = pathinfo($m[1], PATHINFO_FILENAME);
        $candidate = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'opt'
            . DIRECTORY_SEPARATOR . $base . '-' . $width . '.webp';
        if (is_file($candidate)) {
            return url('img/opt/' . $base . '-' . $width . '.webp');
        }
    }
    return url($path);
}

/** A member's service bookings, joined with service details, newest first. */
function user_service_bookings(int $userId): array
{
    return db_all(
        'SELECT b.*, s.title AS service_title, s.icon AS service_icon, s.image AS service_image,
                s.provider AS service_provider, s.price AS service_price,
                s.duration AS service_duration, s.payment_method AS service_payment
         FROM service_bookings b
         LEFT JOIN services s ON s.id = b.service_id
         WHERE b.user_id = ?
         ORDER BY b.created_at DESC',
        [$userId]
    );
}

/** Count total / active / completed bookings from a booking list. */
function booking_counts(array $bookings): array
{
    $counts = ['total' => count($bookings), 'active' => 0, 'completed' => 0];
    foreach ($bookings as $booking) {
        if (in_array($booking['status'], ['pending', 'confirmed'], true)) {
            $counts['active']++;
        } elseif ($booking['status'] === 'completed') {
            $counts['completed']++;
        }
    }
    return $counts;
}

/**
 * Escape LIKE wildcards in a user-supplied search term so '%', '_' and '!'
 * match literally. Uses '!' as the escape character and must be paired with
 * an explicit `ESCAPE '!'` clause in the query — this works regardless of
 * the server's NO_BACKSLASH_ESCAPES sql_mode.
 */
function like_escape(string $term): string
{
    $term = str_replace('!', '!!', $term);
    $term = str_replace('%', '!%', $term);
    return str_replace('_', '!_', $term);
}

/** Abort to upgrade.php when the database has not been migrated yet. */
function require_upgraded(): void
{
    if (!content_tables_ready()) {
        flash_set('error', 'The database needs a one-time upgrade before this page can be used.');
        redirect(url('upgrade.php'));
    }
}

/** Alert shown on public pages when the database needs migrating. */
function upgrade_notice(): string
{
    return '<div class="alert alert--error" role="alert">'
        . 'This installation needs a one-time database upgrade — open '
        . '<a href="' . e(url('upgrade.php')) . '">upgrade.php</a> to finish the setup.'
        . '<button type="button" class="alert__close" aria-label="Dismiss">&times;</button></div>';
}

/**
 * Cancel one of a user's own service bookings (pending or confirmed only).
 * The UPDATE itself re-checks the status so a concurrent change (e.g. an
 * administrator completing the booking) can never be overwritten.
 * @return array{ok:bool,error?:string}
 */
function cancel_service_booking(int $bookingId, int $userId): array
{
    $booking = db_one('SELECT id, status FROM service_bookings WHERE id = ? AND user_id = ?', [$bookingId, $userId]);
    if (!$booking) {
        return ['ok' => false, 'error' => 'That booking could not be found.'];
    }
    if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
        return ['ok' => false, 'error' => 'Only pending or confirmed bookings can be cancelled.'];
    }
    $changed = db_exec(
        "UPDATE service_bookings SET status = 'cancelled', updated_at = NOW()
         WHERE id = ? AND user_id = ? AND status IN ('pending', 'confirmed')",
        [$bookingId, $userId]
    );
    if ($changed === 0) {
        return ['ok' => false, 'error' => 'That booking is no longer pending or confirmed.'];
    }
    return ['ok' => true];
}

/**
 * Change the date/time of one of a user's own bookings.
 * Any change sends the booking back to "pending" so an administrator
 * has to approve it again.
 *
 * @return array{ok:bool,error?:string}
 */
function reschedule_service_booking(int $bookingId, int $userId, string $date, string $slot, string $notes): array
{
    $booking = db_one('SELECT id, service_id, status FROM service_bookings WHERE id = ? AND user_id = ?',
        [$bookingId, $userId]);
    if (!$booking) {
        return ['ok' => false, 'error' => 'That booking could not be found.'];
    }
    if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
        return ['ok' => false, 'error' => 'Only pending or confirmed bookings can be changed.'];
    }

    $today   = new DateTime('today');
    $maxDate = (new DateTime('today'))->modify('+365 days');
    $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $date || $dateObj < $today || $dateObj > $maxDate) {
        return ['ok' => false, 'error' => 'Please choose a valid booking date (today or within the next 12 months).'];
    }
    if (!in_array($slot, SERVICE_TIME_SLOTS, true)) {
        return ['ok' => false, 'error' => 'Please choose a preferred time slot.'];
    }
    if (mb_strlen($notes) > 1000) {
        return ['ok' => false, 'error' => 'Please keep your notes under 1000 characters.'];
    }

    // Serialize per member (lock their users row) so the duplicate check and
    // the update cannot race a concurrent booking request from the same account.
    db()->begin_transaction();
    try {
        db_one('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
        $duplicate = db_val(
            "SELECT id FROM service_bookings
             WHERE service_id = ? AND user_id = ? AND booking_date = ? AND time_slot = ?
               AND status IN ('pending', 'confirmed') AND id <> ? LIMIT 1",
            [$booking['service_id'], $userId, $date, $slot, $bookingId]
        );
        if ($duplicate) {
            db()->commit();
            return ['ok' => false, 'error' => 'You already have another booking for this service in that time slot.'];
        }

        $changed = db_exec(
            "UPDATE service_bookings
             SET booking_date = ?, time_slot = ?, notes = ?, status = 'pending',
                 rescheduled_at = NOW(), updated_at = NOW()
             WHERE id = ? AND user_id = ? AND status IN ('pending', 'confirmed')",
            [$date, $slot, $notes, $bookingId, $userId]
        );
        db()->commit();
        if ($changed === 0) {
            return ['ok' => false, 'error' => 'That booking is no longer pending or confirmed.'];
        }
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }
    return ['ok' => true];
}

/** Return a valid Font Awesome icon class for a service. */
function service_icon(?string $icon): string
{
    $icon = (string) $icon;
    return isset(SERVICE_ICONS[$icon]) ? $icon : 'fa-bell-concierge';
}

/** Format a service price; 0 means "On request". */
function format_price($amount): string
{
    $amount = (float) $amount;
    if ($amount <= 0) {
        return 'On request';
    }
    $decimals = fmod($amount, 1.0) > 0 ? 2 : 0;
    return '৳' . number_format($amount, $decimals);
}

/**
 * Validate an optional post-login redirect target.
 * Only same-site relative paths are accepted (prevents open redirects).
 */
function safe_next_path($next): ?string
{
    if (!is_string($next)) {
        return null;
    }
    $next = trim($next);
    if ($next === '' || strlen($next) > 500) {
        return null;
    }
    if ($next[0] !== '/' || strpos($next, '//') === 0) {
        return null;
    }
    if (preg_match('#[\\\\\r\n\t]#', $next)) {
        return null;
    }
    $parts = parse_url($next);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return null;
    }
    return $next;
}

/**
 * A URL safe to place in an href attribute: only http(s) and protocol-relative
 * or relative URLs pass. Blocks scheme-based values such as `javascript:…`
 * that HTML-escaping alone cannot neutralise.
 */
function safe_url(?string $url): string
{
    // Strip control characters (browsers ignore them when parsing URLs, which
    // could otherwise let "java\tscript:" slip past the scheme check).
    $url = preg_replace('/[\x00-\x1F\x7F]/', '', (string) $url);
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^([a-z][a-z0-9+.-]*)://#i', $url, $m)) {
        return in_array(strtolower($m[1]), ['http', 'https'], true) ? $url : '';
    }
    if (strpos($url, '//') === 0) {
        return $url;
    }
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
        return ''; // any other scheme (javascript:, data:, mailto:, …)
    }
    return $url;
}

/** Resolve an image reference (uploads filename or img/ path) to a safe URL. */
function image_url(?string $image): string
{
    $image = trim((string) $image);
    if ($image === '') {
        return url('img/p1.jpg'); // sensible fallback
    }
    // Uploads are stored as bare filenames.
    if (preg_match('#^[A-Za-z0-9][A-Za-z0-9._\-]*$#', $image)) {
        return url(UPLOAD_URL . '/' . $image);
    }
    // Legacy / seeded paths such as "img/biryani1.jpg".
    if (preg_match('#^img/[\w.\-]+$#', $image)) {
        return url($image);
    }
    return url('img/p1.jpg');
}
