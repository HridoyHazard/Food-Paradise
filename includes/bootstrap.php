<?php
/**
 * Food Paradise — single entry point for every page.
 * require this first; it wires up config, DB, helpers and the session.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0'); // never leak errors to visitors; check the PHP log
date_default_timezone_set('Asia/Dhaka');

require __DIR__ . '/config.php';
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/uploads.php';
