<?php
require __DIR__ . '/includes/bootstrap.php';

// Logout must be a deliberate, same-site action: POST with a valid CSRF
// token (see the small forms in the site headers). A plain GET just goes home.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    logout_user();

    // Start a brand-new session so the goodbye message survives the logout
    // (a plain restart would reuse the destroyed session's ID, and the
    // cookie-deletion header would then discard it).
    session_start();
    session_regenerate_id(true);
    flash_set('success', 'You have been signed out. See you soon!');
}

redirect(url('index.php'));
