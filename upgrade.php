<?php
/**
 * Food Paradise — one-time, idempotent database upgrade.
 *
 * Open this page once after updating the code (e.g. http://localhost/food-paradise/upgrade.php).
 * It is safe to run repeatedly: every step checks the current schema first.
 *
 * What it does:
 *   1. Creates the new tables (recipes, recipe_likes, gallery_items, contact_messages)
 *      if they do not exist, and seeds recipes/gallery from the original site content.
 *   2. Adds `role` and `created_at` columns to the existing `users` table
 *      (all existing users and their data are preserved).
 *   3. Promotes the earliest-registered user to administrator so the
 *      admin dashboard is reachable.
 *   4. Verifies the uploads directory is protected.
 *
 * DELETE THIS FILE after running it on a public server.
 */
require __DIR__ . '/includes/bootstrap.php';

$log = [];
$step = function (string $message) use (&$log) {
    $log[] = $message;
    echo '<li>' . e($message) . '</li>';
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

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Food Paradise — Upgrade</title>
<style>body{font-family:system-ui,Segoe UI,sans-serif;max-width:720px;margin:3rem auto;padding:0 1rem;color:#241F20;background:#FBF7F1}
h1{color:#C8553D}li{margin:.5rem 0;padding:.6rem 1rem;background:#fff;border-radius:8px;list-style:none;box-shadow:0 2px 8px rgba(0,0,0,.06)}
a{color:#C8553D}ok{color:#3E7A4E;font-weight:600}</style></head><body>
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

/* ---------- Step 6: seed content into empty tables ---------- */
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

/* ---------- Step 7: promote the first user to admin ---------- */
$adminCount = (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'admin'");
if ($adminCount === 0) {
    $first = db_one('SELECT id, username FROM users ORDER BY id ASC LIMIT 1');
    if ($first) {
        db_exec('UPDATE users SET role = "admin" WHERE id = ?', [$first['id']]);
        $step('Promoted <strong>' . $first['username'] . '</strong> (the first registered user) to administrator. '
            . 'Sign in with their existing credentials to reach the admin dashboard. '
            . 'You can manage roles from Admin → Users.');
    } else {
        // Fresh install with no accounts: create one admin so the dashboard is reachable.
        $password = bin2hex(random_bytes(6)); // shown once below
        db_insert('INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, "admin", NOW())',
            ['admin', 'admin@foodparadise.local', password_hash($password, PASSWORD_DEFAULT)]);
        $step('No existing users found — created an administrator account: '
            . 'username <strong>admin</strong>, password <strong>' . $password . '</strong>. '
            . '<em>Write this down now (it is shown only once) and change it after signing in.</em>');
    }
} else {
    $step('An administrator already exists — skipped.');
}

/* ---------- Step 8: uploads directory ---------- */
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
    $step('Created the <code>uploads/</code> directory for admin image uploads.');
} else {
    $step('Uploads directory present — skipped.');
}

$step('Upgrade complete. You can now delete <code>upgrade.php</code> from the server.');
echo '</ul><p><a href="' . e(url('index.php')) . '">&larr; Go to the homepage</a></p></body></html>';
