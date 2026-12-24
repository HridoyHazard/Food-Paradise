<?php
/**
 * Food Paradise — central configuration.
 *
 * Copy config.local.example.php to config.local.php to override any setting
 * without touching the committed defaults (config.local.php is git-ignored).
 */

defined('APP_NAME') or define('APP_NAME', 'Food Paradise');

// Optional local overrides (never committed) — loaded first so they take effect.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// ----- Database -------------------------------------------------------------
// Production hosts can inject these through environment variables instead of
// writing credentials to disk. config.local.php (git-ignored) overrides them.
defined('DB_HOST') or define('DB_HOST', getenv('FP_DB_HOST') ?: 'localhost');
defined('DB_USER') or define('DB_USER', getenv('FP_DB_USER') ?: 'root');
defined('DB_PASS') or define('DB_PASS', getenv('FP_DB_PASS') ?: '');
defined('DB_NAME') or define('DB_NAME', getenv('FP_DB_NAME') ?: 'food_paradise');

// ----- Uploads --------------------------------------------------------------
defined('UPLOAD_DIR') or define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
defined('UPLOAD_URL') or define('UPLOAD_URL', 'uploads');
defined('MAX_UPLOAD_BYTES') or define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB

// ----- Application ----------------------------------------------------------
defined('BASE_URL') or define('BASE_URL', getenv('FP_BASE_URL') ?: ''); // e.g. '/food-paradise'

// ----- Sessions / abuse protection -----------------------------------------
defined('SESSION_NAME') or define('SESSION_NAME', 'FP_SESSION');
defined('SESSION_IDLE_SECONDS') or define('SESSION_IDLE_SECONDS', 2 * 60 * 60); // 2 hours
defined('LOGIN_WINDOW_SECONDS') or define('LOGIN_WINDOW_SECONDS', 15 * 60);
defined('LOGIN_MAX_IDENTITY_ATTEMPTS') or define('LOGIN_MAX_IDENTITY_ATTEMPTS', 8);
defined('LOGIN_MAX_IP_ATTEMPTS') or define('LOGIN_MAX_IP_ATTEMPTS', 25);
defined('CONTACT_COOLDOWN_SECONDS') or define('CONTACT_COOLDOWN_SECONDS', 20);

// Allowed recipe / gallery categories.
defined('CATEGORIES') or define('CATEGORIES', [
    'Biryani', 'Curry', 'Dessert', 'Fast Food', 'Noodles', 'Salad', 'Seafood', 'Soup', 'Vegan',
]);

// Bookable service time slots (public services page + admin bookings).
defined('SERVICE_TIME_SLOTS') or define('SERVICE_TIME_SLOTS', [
    'Morning (9 AM – 12 PM)',
    'Afternoon (12 PM – 4 PM)',
    'Evening (4 PM – 8 PM)',
]);

// Font Awesome icon choices for services (key => label).
defined('SERVICE_ICONS') or define('SERVICE_ICONS', [
    'fa-bell-concierge'    => 'Concierge (default)',
    'fa-camera'            => 'Photography',
    'fa-bowl-food'         => 'Food / Recipes',
    'fa-pen-nib'           => 'Writing / Articles',
    'fa-graduation-cap'    => 'Cooking course',
    'fa-headset'           => 'Support',
    'fa-utensils'          => 'Catering / Dining',
    'fa-truck-fast'        => 'Delivery',
    'fa-champagne-glasses' => 'Events',
    'fa-leaf'              => 'Healthy / Vegan',
    'fa-star'              => 'Premium',
    'fa-calendar-check'    => 'Booking / Planning',
]);

// Optional social profiles shown in the footer. Add entries as
// 'fa-brands fa-youtube' => ['label' => 'YouTube', 'url' => 'https://…'].
defined('SOCIAL_LINKS') or define('SOCIAL_LINKS', []);
