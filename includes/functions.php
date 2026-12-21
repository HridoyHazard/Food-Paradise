<?php
/**
 * Food Paradise — shared helpers (escaping, flash messages, redirects, formatting).
 */

/** HTML-escape a value for safe output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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

/** Build a URL that respects BASE_URL. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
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
    $items = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text)));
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
    // Keep current filters in pagination links.
    $qs = $_GET;
    unset($qs['page']);
    $make = function (int $p) use ($qs) {
        $qs['page'] = $p;
        return '?' . http_build_query($qs);
    };

    $html = '<nav class="pagination" aria-label="Pagination">';
    $html .= $page > 1
        ? '<a class="pagination__btn" href="' . e($make($page - 1)) . '">&larr; Prev</a>'
        : '<span class="pagination__btn is-disabled">&larr; Prev</span>';

    for ($i = 1; $i <= $pages; $i++) {
        $html .= $i === $page
            ? '<span class="pagination__btn is-active" aria-current="page">' . $i . '</span>'
            : '<a class="pagination__btn" href="' . e($make($i)) . '">' . $i . '</a>';
    }

    $html .= $page < $pages
        ? '<a class="pagination__btn" href="' . e($make($page + 1)) . '">Next &rarr;</a>'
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
        db_val('SELECT 1 FROM recipes LIMIT 1');
        db_val('SELECT 1 FROM gallery_items LIMIT 1');
        db_val('SELECT 1 FROM contact_messages LIMIT 1');
        return $ready = true;
    } catch (Throwable $e) {
        return $ready = false;
    }
}

/**
 * Escape LIKE wildcards in a user-supplied search term so '%' and '_'
 * match literally (MySQL's default LIKE escape character is backslash).
 */
function like_escape(string $term): string
{
    return addcslashes($term, '\\%_');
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

/** Resolve an image reference (uploads filename or img/ path) to a safe URL. */
function image_url(?string $image): string
{
    $image = trim((string) $image);
    if ($image === '') {
        return url('img/p1.jpg'); // sensible fallback
    }
    // Uploads are stored as bare filenames.
    if (preg_match('#^[\w.\-]+$#', $image)) {
        return url(UPLOAD_URL . '/' . $image);
    }
    // Legacy / seeded paths such as "img/biryani1.jpg".
    if (preg_match('#^img/[\w.\-]+$#', $image)) {
        return url($image);
    }
    return url('img/p1.jpg');
}
