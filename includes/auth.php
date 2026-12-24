<?php
/**
 * Food Paradise — authentication, sessions and CSRF.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Harden the session: reject uninitialised IDs and only use cookies.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(SESSION_NAME);
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || getenv('FP_FORCE_HTTPS') === '1';
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,
        'path'     => '/',
    ]);
    session_start();
}

/** Currently logged-in user row (fresh from DB) or null. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    // Expire idle sessions even if the browser keeps the cookie around.
    if (isset($_SESSION['last_activity'])
        && time() - (int) $_SESSION['last_activity'] > SESSION_IDLE_SECONDS) {
        unset($_SESSION['user_id'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        flash_set('error', 'Your session expired after a period of inactivity. Please sign in again.');
        return null;
    }
    static $user = null;
    static $loaded = false;
    if (!$loaded) {
        $loaded = true;
        try {
            $user = db_one('SELECT id, username, email, role, created_at FROM users WHERE id = ?', [$_SESSION['user_id']]);
        } catch (Throwable $e) {
            // Pre-upgrade schema (role/created_at missing) — treat as signed
            // out instead of a fatal error until upgrade.php has been run.
            return null;
        }
        if (!$user) { // account deleted mid-session
            unset($_SESSION['user_id']);
            return null;
        }
    }
    $_SESSION['last_activity'] = time();
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

/** Require any logged-in user; redirects to the sign-in page otherwise. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash_set('error', 'Please sign in to continue.');
        $next = $_SERVER['REQUEST_URI'] ?? '';
        redirect(url('sign.php' . ($next ? '?next=' . urlencode($next) : '')));
    }
    return $user;
}

/** Require an admin; redirects signed-in non-admins home, guests to sign-in. */
function require_admin(): array
{
    $user = current_user();
    if (!$user) {
        flash_set('error', 'Please sign in as an administrator to continue.');
        $next = $_SERVER['REQUEST_URI'] ?? '';
        redirect(url('sign.php' . ($next ? '?next=' . urlencode($next) : '')));
    }
    if ($user['role'] !== 'admin') {
        flash_set('error', 'You do not have permission to access the admin area.');
        redirect(url('index.php'));
    }
    return $user;
}

/* --------------------------- Login throttling -------------------------- */

/** Best-effort client IP (never trust spoofable forwarding headers here). */
function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

/** True once the upgrade has created the login_attempts table. */
function login_attempts_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        return $ready = (bool) db_val(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?',
            [DB_NAME, 'login_attempts']
        );
    } catch (Throwable $e) {
        return $ready = false;
    }
}

/** Stable one-way keys so raw usernames / IP addresses are not stored. */
function login_attempt_keys(string $identity): array
{
    return [
        hash('sha256', mb_strtolower(trim($identity))),
        hash('sha256', client_ip()),
    ];
}

/**
 * Persistent per-identity + per-IP throttle. A new session or cleared cookie
 * no longer resets the counter. Falls back to the session until upgraded.
 */
function login_is_throttled(string $identity): bool
{
    if (!login_attempts_ready()) {
        return (int) ($_SESSION['login_locked_until'] ?? 0) > time();
    }
    [$identityHash, $ipHash] = login_attempt_keys($identity);
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_SECONDS);
    $row = db_one(
        'SELECT COALESCE(SUM(identity_hash = ?), 0) AS identity_count,
                COALESCE(SUM(ip_hash = ?), 0) AS ip_count
         FROM login_attempts WHERE attempted_at >= ?',
        [$identityHash, $ipHash, $since]
    );
    return (int) ($row['identity_count'] ?? 0) >= LOGIN_MAX_IDENTITY_ATTEMPTS
        || (int) ($row['ip_count'] ?? 0) >= LOGIN_MAX_IP_ATTEMPTS;
}

/** Record one failed sign-in; returns true when the caller is now throttled. */
function login_record_failure(string $identity): bool
{
    if (login_attempts_ready()) {
        [$identityHash, $ipHash] = login_attempt_keys($identity);
        db_insert(
            'INSERT INTO login_attempts (identity_hash, ip_hash, attempted_at) VALUES (?, ?, NOW())',
            [$identityHash, $ipHash]
        );
        // Opportunistic cleanup keeps the table tiny without a cron job.
        if (random_int(1, 100) === 1) {
            db_exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        }
        return login_is_throttled($identity);
    }

    $_SESSION['login_fail_count'] = (int) ($_SESSION['login_fail_count'] ?? 0) + 1;
    if ($_SESSION['login_fail_count'] >= 5) {
        $_SESSION['login_fail_count'] = 0;
        $_SESSION['login_locked_until'] = time() + LOGIN_WINDOW_SECONDS;
        return true;
    }
    return false;
}

function login_clear_failures(string $identity): void
{
    unset($_SESSION['login_fail_count'], $_SESSION['login_locked_until']);
    if (login_attempts_ready()) {
        [$identityHash] = login_attempt_keys($identity);
        db_exec('DELETE FROM login_attempts WHERE identity_hash = ?', [$identityHash]);
    }
}

/**
 * Attempt to sign a user in by username or email.
 * Supports legacy unsalted-MD5 hashes: on a successful legacy match the
 * stored hash is transparently upgraded to password_hash().
 *
 * @return array{ok:bool,error?:string}
 */
function attempt_login(string $identity, string $password): array
{
    $identity = trim($identity);
    if ($identity === '' || $password === '') {
        return ['ok' => false, 'error' => 'Please fill in both fields.'];
    }

    if (login_is_throttled($identity)) {
        return ['ok' => false, 'error' => 'Too many failed sign-in attempts. Please wait a few minutes and try again.'];
    }

    $user = db_one('SELECT id, username, password FROM users WHERE username = ? OR email = ? LIMIT 1', [$identity, $identity]);

    if (!$user || !password_verify($password, $user['password'])) {
        // Legacy MD5 fallback (passwords stored before this overhaul).
        if ($user && preg_match('/^[0-9a-f]{32}$/i', $user['password']) && hash_equals(strtolower($user['password']), md5($password))) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            db_exec('UPDATE users SET password = ? WHERE id = ?', [$newHash, $user['id']]);
        } else {
            $locked = login_record_failure($identity);
            return ['ok' => false, 'error' => $locked
                ? 'Too many failed sign-in attempts. Please wait 15 minutes and try again.'
                : 'Incorrect username/email or password.'];
        }
    } elseif (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    login_clear_failures($identity);
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf_token']); // rotate CSRF token with the authenticated session
    return ['ok' => true];
}

/** Shared username validation for registration and profile updates. */
function username_error(string $username): ?string
{
    if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        return 'Username must be 3–50 characters.';
    }
    if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} ._-]*$/u', $username)
        || strpos($username, '  ') !== false
        || substr($username, -1) === ' ') {
        return 'Username can use letters, numbers, spaces, dots, dashes and underscores.';
    }
    return null;
}

/**
 * Register a new account.
 * @return array{ok:bool,error?:string}
 */
function register_user(string $username, string $email, string $password): array
{
    $username = trim($username);
    $email    = mb_strtolower(trim($email));

    if (($usernameError = username_error($username)) !== null) {
        return ['ok' => false, 'error' => $usernameError];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 200) {
        return ['ok' => false, 'error' => 'Please enter a valid email address.'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Password must be at least 8 characters.'];
    }
    if (strlen($password) > 72) {
        return ['ok' => false, 'error' => 'Password must be 72 characters or fewer.'];
    }
    if (db_one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email])) {
        return ['ok' => false, 'error' => 'That email is already registered.'];
    }
    if (db_one('SELECT id FROM users WHERE username = ? LIMIT 1', [$username])) {
        return ['ok' => false, 'error' => 'That username is already taken.'];
    }

    try {
        db_insert("INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, 'user', NOW())",
            [$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (mysqli_sql_exception $e) {
        // Two registrations with the same username/email raced past the checks above.
        if ($e->getCode() === 1062) {
            return ['ok' => false, 'error' => 'That username or email is already taken.'];
        }
        throw $e;
    }
    return ['ok' => true];
}

/**
 * Update a user's own username and email.
 * @return array{ok:bool,error?:string}
 */
function update_user_profile(int $userId, string $username, string $email): array
{
    $username = trim($username);
    $email    = mb_strtolower(trim($email));

    if (($usernameError = username_error($username)) !== null) {
        return ['ok' => false, 'error' => $usernameError];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 200) {
        return ['ok' => false, 'error' => 'Please enter a valid email address.'];
    }
    if (db_one('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1', [$email, $userId])) {
        return ['ok' => false, 'error' => 'That email is already registered to another account.'];
    }
    if (db_one('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1', [$username, $userId])) {
        return ['ok' => false, 'error' => 'That username is already taken.'];
    }

    try {
        db_exec('UPDATE users SET username = ?, email = ? WHERE id = ?', [$username, $email, $userId]);
    } catch (mysqli_sql_exception $e) {
        // A concurrent profile update raced past the uniqueness checks above.
        if ($e->getCode() === 1062) {
            return ['ok' => false, 'error' => 'That username or email is already taken.'];
        }
        throw $e;
    }
    return ['ok' => true];
}

/**
 * Change a user's password after verifying their current one.
 * @return array{ok:bool,error?:string}
 */
function change_user_password(int $userId, string $current, string $new): array
{
    if ($current === '' || $new === '') {
        return ['ok' => false, 'error' => 'Please fill in your current and new password.'];
    }
    $row = db_one('SELECT password FROM users WHERE id = ?', [$userId]);
    if (!$row) {
        return ['ok' => false, 'error' => 'Account not found.'];
    }

    $valid = password_verify($current, $row['password']);
    if (!$valid && preg_match('/^[0-9a-f]{32}$/i', $row['password']) && hash_equals(strtolower($row['password']), md5($current))) {
        $valid = true; // legacy MD5 hash
    }
    if (!$valid) {
        return ['ok' => false, 'error' => 'Your current password is incorrect.'];
    }
    if (strlen($new) < 8) {
        return ['ok' => false, 'error' => 'New password must be at least 8 characters.'];
    }
    if (strlen($new) > 72) {
        return ['ok' => false, 'error' => 'New password must be 72 characters or fewer.'];
    }
    if (hash_equals($current, $new)) {
        return ['ok' => false, 'error' => 'Your new password must be different from the current one.'];
    }

    db_exec('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $userId]);
    session_regenerate_id(true);
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf_token']);
    return ['ok' => true];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

/* ------------------------------- CSRF ---------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Abort with 403 unless the request carries a valid CSRF token. */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        die('Invalid security token. Please go back and try again.');
    }
}
