<?php
/**
 * Sign-in handler (form posts here from sign.php).
 */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('sign.php'));
}

csrf_verify();

$next   = safe_next_path((string) ($_POST['next'] ?? ''));
$result = attempt_login((string) ($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''));

if ($result['ok']) {
    flash_set('success', 'Welcome back, ' . current_user()['username'] . '!');
    redirect($next ?? url('welcome.php'));
}

$_SESSION['auth_error'] = $result['error'] ?? 'Sign-in failed. Please try again.';
$_SESSION['auth_old']   = ['username' => trim((string) ($_POST['username'] ?? '')), 'email' => ''];
redirect(url('sign.php' . ($next ? '?next=' . urlencode($next) : '')));
