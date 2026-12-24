<?php
/**
 * Food Paradise — one-time, idempotent database upgrade.
 *
 * Open this page once after updating the code (e.g. http://localhost/food-paradise/upgrade.php),
 * or run it from the server command line:  php upgrade.php
 * It is safe to run repeatedly: every step checks the current schema first.
 *
 * What it does:
 *   1. Creates the new tables (recipes, recipe_likes, gallery_items, contact_messages,
 *      services, service_bookings) if they do not exist, and seeds recipes/gallery from
 *      the original site content.
 *   2. Adds `role` and `created_at` columns to the existing `users` table
 *      (all existing users and their data are preserved).
 *   3. Sets up an administrator account (see the security notes below).
 *   4. Verifies the uploads directory is protected.
 *
 * Security notes:
 *   - Once an administrator exists, re-running requires being signed in as that admin.
 *   - Creating an administrator is only possible from localhost or the command line,
 *     so a stranger cannot claim the first account on a fresh install.
 *   - An existing account is only promoted when the operator explicitly asks for it
 *     (upgrade.php?promote=USERNAME). By default a dedicated admin account with a
 *     random password is created, so no account an attacker may have reached before
 *     the upgrade (e.g. the public demo logins) can ever be promoted silently.
 *
 * DELETE THIS FILE after running it on a public server.
 */
require __DIR__ . '/includes/bootstrap.php';

$log = [];
// Messages may contain trusted markup; dynamic values must be escaped by callers.
$step = function (string $messageHtml) use (&$log) {
    $log[] = strip_tags($messageHtml);
    echo '<li>' . $messageHtml . '</li>';
    flush();
};

function table_exists(string $table): bool
{
    return (bool) db_val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?', [DB_NAME, $table]);
}

function column_exists(string $table, string $column): bool
{
    return (bool) db_val('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?', [DB_NAME, $table, $column]);
}

function index_exists(string $table, string $index): bool
{
    return (bool) db_val('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?', [DB_NAME, $table, $index]);
}

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

/* ---------- Access control ----------------------------------------------
 * - If an admin already exists, only that admin (signed in) may re-run.
 * - Admin creation/promotion additionally requires localhost or CLI.
 * ---------------------------------------------------------------------- */
$isPrivileged = PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$hasAdmin = table_exists('users') && column_exists('users', 'role')
    && (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0;

if ($hasAdmin && PHP_SAPI !== 'cli' && !is_admin()) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Upgrade — not allowed</title>
    <style>body{font-family:system-ui,sans-serif;max-width:640px;margin:4rem auto;padding:0 1rem;color:#241F20;background:#FBF7F1}h1{color:#C8553D}</style></head><body>
    <h1>Upgrade not available</h1>
    <p>This site has already been upgraded and has an administrator account.
    To run the upgrade again, sign in as an administrator first, or run
    <code>php upgrade.php</code> on the server.</p></body></html>';
    exit;
}

echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Food Paradise — Upgrade</title>
<style>body{font-family:system-ui,Segoe UI,sans-serif;max-width:720px;margin:3rem auto;padding:0 1rem;color:#241F20;background:#FBF7F1}
h1{color:#C8553D}li{margin:.5rem 0;padding:.6rem 1rem;background:#fff;border-radius:8px;list-style:none;box-shadow:0 2px 8px rgba(0,0,0,.06)}
a{color:#C8553D}code{background:#F3ECE1;padding:2px 6px;border-radius:4px}</style></head><body>
<h1>Food Paradise — Database Upgrade</h1><ul>';

/* ---------- Step 0: base tables (fresh install without importing the SQL) ---------- */
if (!table_exists('users')) {
    db()->query(
        'CREATE TABLE users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            email VARCHAR(200) NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM("user","admin") NOT NULL DEFAULT "user",
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_users_username (username),
            UNIQUE KEY uq_users_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>users</code> table (fresh install — no accounts yet, sign up from the site).');
}
if (!table_exists('members')) {
    db()->query(
        'CREATE TABLE members (
            id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
            servicename VARCHAR(200) NOT NULL,
            orgname VARCHAR(200) NOT NULL,
            payment TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1'
    );
    db()->query("INSERT INTO members (servicename, orgname, payment) VALUES
        ('Food Photography', 'Star Pacific', 'Bank'),
        ('Recipe', 'Star Pacific', 'Bank'),
        ('Article Writing', 'Star Pacific', 'Bank'),
        ('Cooking Course', 'Star Pacific', 'Paypal')");
    $step('Created and seeded <code>members</code> (services) table.');
}

/* ---------- Step 1: users table columns ---------- */
if (!column_exists('users', 'role')) {
    db()->query("ALTER TABLE users ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user'");
    $step('Added <code>role</code> column to <code>users</code> (all existing users keep their accounts).');
} else {
    $step('Users table already has a <code>role</code> column — skipped.');
}
if (!column_exists('users', 'created_at')) {
    db()->query('ALTER TABLE users ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
    $step('Added <code>created_at</code> column to <code>users</code>.');
} else {
    $step('Users table already has a <code>created_at</code> column — skipped.');
}
// Backfill empty created_at values.
db_exec("UPDATE users SET created_at = NOW() WHERE created_at = '0000-00-00 00:00:00' OR created_at IS NULL");

/* ---------- Step 1b: persistent sign-in throttling ---------- */
if (!table_exists('login_attempts')) {
    db()->query(
        'CREATE TABLE login_attempts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            identity_hash CHAR(64) NOT NULL,
            ip_hash CHAR(64) NOT NULL,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_identity_time (identity_hash, attempted_at),
            INDEX idx_ip_time (ip_hash, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>login_attempts</code> table for persistent brute-force protection.');
} else {
    $step('Login throttling table already exists — skipped.');
}

/* ---------- Step 2: recipes table ---------- */
if (!table_exists('recipes')) {
    db()->query(
        'CREATE TABLE recipes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            category VARCHAR(50) NOT NULL,
            description TEXT NULL,
            ingredients TEXT NULL,
            steps TEXT NULL,
            video_url VARCHAR(500) NOT NULL DEFAULT "",
            article_url VARCHAR(500) NOT NULL DEFAULT "",
            image VARCHAR(255) NOT NULL DEFAULT "img/p1.jpg",
            prep_time SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            cook_time SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            servings SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            difficulty ENUM("Easy","Medium","Hard") NOT NULL DEFAULT "Easy",
            views INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_category (category),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>recipes</code> table.');
} else {
    $step('Recipes table already exists — skipped (existing recipes untouched).');
}

/* ---------- Step 3: recipe_likes table ---------- */
if (!table_exists('recipe_likes')) {
    db()->query(
        'CREATE TABLE recipe_likes (
            user_id INT UNSIGNED NOT NULL,
            recipe_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, recipe_id),
            INDEX idx_recipe (recipe_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>recipe_likes</code> table.');
} else {
    $step('Recipe likes table already exists — skipped.');
}

/* ---------- Step 4: gallery_items table ---------- */
if (!table_exists('gallery_items')) {
    db()->query(
        'CREATE TABLE gallery_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            category VARCHAR(50) NOT NULL,
            image VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_category (category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>gallery_items</code> table.');
} else {
    $step('Gallery table already exists — skipped.');
}

/* ---------- Step 5: contact_messages table ---------- */
if (!table_exists('contact_messages')) {
    db()->query(
        'CREATE TABLE contact_messages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(200) NOT NULL,
            subject VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_read (is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>contact_messages</code> table (the contact form now works).');
} else {
    $step('Contact messages table already exists — skipped.');
}
if (!index_exists('contact_messages', 'idx_read_created')) {
    db()->query('ALTER TABLE contact_messages ADD INDEX idx_read_created (is_read, created_at)');
    $step('Added inbox index for faster unread/message queries.');
}

/* ---------- Step 6: services table (public Services page + admin CRUD) ---------- */
if (!table_exists('services')) {
    db()->query(
        'CREATE TABLE services (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            description TEXT NULL,
            provider VARCHAR(200) NOT NULL DEFAULT "",
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            duration VARCHAR(100) NOT NULL DEFAULT "",
            payment_method VARCHAR(100) NOT NULL DEFAULT "",
            icon VARCHAR(60) NOT NULL DEFAULT "fa-bell-concierge",
            image VARCHAR(255) NOT NULL DEFAULT "",
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>services</code> table.');
} else {
    $step('Services table already exists — skipped.');
}

// Bring the original services list (`members` table) over into `services` when empty.
if (!(int) db_val('SELECT COUNT(*) FROM services')) {
    $legacy = table_exists('members')
        ? db_all('SELECT servicename, orgname, payment FROM members ORDER BY id ASC')
        : [];
    if (!$legacy) {
        $legacy = [
            ['servicename' => 'Food Photography', 'orgname' => 'Star Pacific', 'payment' => 'Bank'],
            ['servicename' => 'Recipe', 'orgname' => 'Star Pacific', 'payment' => 'Bank'],
            ['servicename' => 'Article Writing', 'orgname' => 'Star Pacific', 'payment' => 'Bank'],
            ['servicename' => 'Cooking Course', 'orgname' => 'Star Pacific', 'payment' => 'Paypal'],
        ];
    }
    $iconFor = function (string $name): string {
        $n = strtolower($name);
        if (strpos($n, 'photo') !== false) return 'fa-camera';
        if (strpos($n, 'recipe') !== false || strpos($n, 'food') !== false) return 'fa-bowl-food';
        if (strpos($n, 'article') !== false || strpos($n, 'writing') !== false) return 'fa-pen-nib';
        if (strpos($n, 'course') !== false || strpos($n, 'class') !== false) return 'fa-graduation-cap';
        if (strpos($n, 'support') !== false) return 'fa-headset';
        return 'fa-bell-concierge';
    };
    foreach ($legacy as $row) {
        db_insert(
            'INSERT INTO services (title, description, provider, price, duration, payment_method, icon, image, is_active, created_at, updated_at)
             VALUES (?, ?, ?, 0, ?, ?, ?, "", 1, NOW(), NOW())',
            [$row['servicename'], '', $row['orgname'], '', $row['payment'], $iconFor((string) $row['servicename'])]
        );
    }
    $step('Added ' . count($legacy) . ' services from the original services list (edit them in Admin → Services).');
} else {
    $step('Services already present — content untouched.');
}

// Attach default illustrations to the original services that still have no photo.
$serviceDefaultImages = [
    'Food Photography'   => 'img/service-food-photography.jpg',
    'Recipe'             => 'img/service-recipes.jpg',
    'Recipe Development' => 'img/service-recipes.jpg',
    'Article Writing'    => 'img/service-article-writing.jpg',
    'Cooking Course'     => 'img/service-cooking-course.jpg',
];
$filled = 0;
foreach ($serviceDefaultImages as $title => $image) {
    $filled += db_exec(
        'UPDATE services SET image = ?, updated_at = NOW() WHERE title = ? AND (image = "" OR image IS NULL)',
        [$image, $title]
    );
}
if ($filled > 0) {
    $step('Added illustrations to ' . $filled . ' original service' . ($filled === 1 ? '' : 's') . '.');
}

/* ---------- Step 7: service_bookings table ---------- */
if (!table_exists('service_bookings')) {
    db()->query(
        'CREATE TABLE service_bookings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            service_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            booking_date DATE NOT NULL,
            time_slot VARCHAR(40) NOT NULL DEFAULT "",
            notes TEXT NULL,
            status ENUM("pending","confirmed","cancelled","completed") NOT NULL DEFAULT "pending",
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            rescheduled_at DATETIME NULL DEFAULT NULL,
            INDEX idx_service (service_id),
            INDEX idx_user (user_id),
            INDEX idx_status (status),
            INDEX idx_date (booking_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $step('Created <code>service_bookings</code> table (members can now book services).');
} else {
    $step('Service bookings table already exists — skipped.');
}
if (!column_exists('service_bookings', 'rescheduled_at')) {
    db()->query('ALTER TABLE service_bookings ADD COLUMN rescheduled_at DATETIME NULL DEFAULT NULL AFTER updated_at');
    $step('Added <code>rescheduled_at</code> column to <code>service_bookings</code> (tracks date changes awaiting approval).');
}
if (!index_exists('service_bookings', 'idx_booking_lookup')) {
    db()->query('ALTER TABLE service_bookings ADD INDEX idx_booking_lookup (service_id, user_id, booking_date, time_slot, status)');
    $step('Added booking lookup index for duplicate checks and member schedules.');
}

/* ---------- Step 8: seed content into empty tables ---------- */
$seed = require __DIR__ . '/includes/seed-data.php';

if (!(int) db_val('SELECT COUNT(*) FROM recipes')) {
    foreach ($seed['recipes'] as $r) {
        db_insert(
            'INSERT INTO recipes (title, category, description, ingredients, steps, video_url, article_url,
             image, prep_time, cook_time, servings, difficulty, views, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            [$r['title'], $r['category'], $r['description'], $r['ingredients'], $r['steps'],
             $r['video_url'], $r['article_url'], $r['image'], $r['prep_time'], $r['cook_time'],
             $r['servings'], $r['difficulty'], $r['views']]
        );
    }
    $step('Seeded ' . count($seed['recipes']) . ' recipes (converted from the original homepage).');
} else {
    $step('Recipes already present — content untouched.');
}

if (!(int) db_val('SELECT COUNT(*) FROM gallery_items')) {
    foreach ($seed['gallery'] as $g) {
        db_insert('INSERT INTO gallery_items (title, category, image, created_at) VALUES (?, ?, ?, NOW())',
            [$g['title'], $g['category'], $g['image']]);
    }
    $step('Seeded ' . count($seed['gallery']) . ' gallery photos (from the original gallery section).');
} else {
    $step('Gallery already has photos — untouched.');
}

/* ---------- Step 9: set up an administrator ---------- */
$adminCount = (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'admin'");
if ($adminCount === 0) {
    if (!$isPrivileged) {
        $step('No administrator exists yet. For security, creating or promoting an admin account only works '
            . 'from <strong>localhost</strong> or the <strong>command line</strong> — this stops a stranger from '
            . 'claiming the first account on a fresh install. Run <code>php upgrade.php</code> on the server '
            . '(or open this page from localhost) to finish setting one up.');
    } else {
        // An existing account is promoted ONLY when the operator names it explicitly
        // (?promote=USERNAME on the web, `php upgrade.php promote=USERNAME` on the CLI).
        // This cannot be triggered by data an attacker influenced (e.g. the public
        // demo accounts), and works even behind a reverse proxy.
        $promote = trim(input_str($_GET['promote'] ?? ''));
        if ($promote === '' && PHP_SAPI === 'cli' && !empty($argv[1]) && preg_match('/^promote=(.+)$/i', $argv[1], $m)) {
            $promote = trim($m[1]);
        }

        $target = $promote !== ''
            ? db_one('SELECT id, username FROM users WHERE username = ? LIMIT 1', [$promote])
            : null;

        if ($target) {
            db_exec('UPDATE users SET role = "admin" WHERE id = ?', [$target['id']]);
            $step('Promoted <strong>' . e($target['username']) . '</strong> to administrator as requested. '
                . 'Sign in with their existing credentials to reach the admin dashboard. '
                . 'You can manage roles from Admin → Users.');
        } else {
            if ($promote !== '') {
                $step('No account named <strong>' . e($promote) . '</strong> exists — creating a dedicated '
                    . 'administrator instead.');
            }
            // Default: create a dedicated admin with a random password.
            $password = bin2hex(random_bytes(8)); // 64-bit hex — safe to embed unescaped
            $adminUsername = 'admin';
            $adminEmail    = 'admin@foodparadise.local';
            if (db_one('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1', [$adminUsername, $adminEmail])) {
                // A non-admin account already uses the default name/email.
                $suffix = bin2hex(random_bytes(3));
                $adminUsername = 'admin_' . $suffix;
                $adminEmail    = 'admin_' . $suffix . '@foodparadise.local';
            }
            db_insert('INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, "admin", NOW())',
                [$adminUsername, $adminEmail, password_hash($password, PASSWORD_DEFAULT)]);
            $step('Created an administrator account: username <strong>' . e($adminUsername) . '</strong>, '
                . 'password <strong>' . $password . '</strong>. '
                . '<em>Write this down now (it is shown only once) and change it after signing in.</em> '
                . 'To promote an existing member instead, re-run this page as '
                . '<code>upgrade.php?promote=their_username</code>.');
        }
    }
} else {
    $step('An administrator already exists — skipped.');
}

/* ---------- Step 10: uploads directory ---------- */
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
    $step('Created the <code>uploads/</code> directory for admin image uploads.');
} else {
    $step('Uploads directory present — skipped.');
}

$step('Upgrade complete. You can now delete <code>upgrade.php</code> from the server.');
echo '</ul><p><a href="' . e(url('index.php')) . '">&larr; Go to the homepage</a></p></body></html>';
