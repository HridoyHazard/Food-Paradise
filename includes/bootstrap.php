<?php
/**
 * Food Paradise — single entry point for every page.
 * require this first; it wires up config, DB, helpers and the session.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0'); // never leak errors to visitors; check the PHP log
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Dhaka');
if (function_exists('header_remove')) {
    header_remove('X-Powered-By');
}

// Baseline security headers for every response (skipped on CLI and once
// output has already started, e.g. when a streaming library takes over).
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('X-Permitted-Cross-Domain-Policies: none');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "img-src 'self' data:; "
        . "style-src 'self'; "
        . "font-src 'self' data:; "
        . "script-src 'self'; "
        . "connect-src 'self'; media-src 'self'; "
        . "object-src 'none'; worker-src 'self'; manifest-src 'self'; "
        . "frame-ancestors 'self'; base-uri 'self'; form-action 'self'"
    );
}

require __DIR__ . '/config.php';
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/uploads.php';
