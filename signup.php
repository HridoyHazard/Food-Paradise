<?php
/**
 * Registration handler (form posts here from sign.php).
 */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('sign.php?mode=signup'));
}

csrf_verify();

$next   = safe_next_path((string) ($_POST['next'] ?? ''));
$result = register_user((string) ($_POST['username'] ?? ''), (string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));

if ($result['ok']) {
    // Sign the new user in straight away.
    attempt_login((string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''));
    flash_set('success', 'Welcome to Food Paradise, ' . current_user()['username'] . '! Your account is ready.');
    redirect($next ?? url('welcome.php'));
}

$_SESSION['auth_error'] = $result['error'] ?? 'Registration failed. Please try again.';
$_SESSION['auth_old']   = [
    'username' => trim((string) ($_POST['username'] ?? '')),
    'email'    => trim((string) ($_POST['email'] ?? '')),
];
redirect(url('sign.php?mode=signup' . ($next ? '&next=' . urlencode($next) : '')));
