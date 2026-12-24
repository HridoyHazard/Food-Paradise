<?php
/**
 * Copy this file to includes/config.local.php on your server and fill in the
 * database details from your hosting control panel.
 *
 * config.local.php is git-ignored and must never be committed or placed in a
 * public deployment archive. Environment variables take precedence when set.
 */

define('DB_HOST', getenv('FP_DB_HOST') ?: 'sqlXXX.infinityfree.com');
define('DB_USER', getenv('FP_DB_USER') ?: 'if0_XXXXXXXX');
define('DB_PASS', getenv('FP_DB_PASS') ?: 'your_database_password');
define('DB_NAME', getenv('FP_DB_NAME') ?: 'if0_XXXXXXXX_food_paradise');

// Optional: set only when the site is served from a sub-folder.
// define('BASE_URL', getenv('FP_BASE_URL') ?: '/food-paradise');
