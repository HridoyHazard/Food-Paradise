<?php
/**
 * Registration handler (form posts here from sign.php).
 */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('sign.php?mode=signup'));
}

csrf_verify();

$next     = safe_next_path(input_str($_POST['next'] ?? ''));
$username = trim(input_str($_POST['username'] ?? ''));
$email    = trim(input_str($_POST['email'] ?? ''));
$password = input_str($_POST['password'] ?? '');
$result   = register_user($username, $email, $password);

if ($result['ok']) {
    // Sign the new user in straight away.
    $login = attempt_login($username, $password);
    $user  = $login['ok'] ? current_user() : null;
    if ($user) {
        flash_set('success', 'Welcome to Food Paradise, ' . $user['username'] . '! Your account is ready.');
        redirect($next ?? url('welcome.php'));
    }
    flash_set('success', 'Your account is ready. Please sign in to continue.');
    redirect(url('sign.php' . ($next ? '?next=' . urlencode($next) : '')));
}

$_SESSION['auth_error'] = $result['error'] ?? 'Registration failed. Please try again.';
$_SESSION['auth_old']   = [
    'username' => $username,
    'email'    => $email,
];
redirect(url('sign.php?mode=signup' . ($next ? '&next=' . urlencode($next) : '')));
