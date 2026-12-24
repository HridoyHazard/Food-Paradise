<?php
/**
 * Combined sign-in / sign-up page.
 * The actual handlers live in login.php and signup.php.
 */
require __DIR__ . '/includes/bootstrap.php';

$next = safe_next_path(input_str($_GET['next'] ?? ''));

if (is_logged_in()) {
    redirect($next ?? url('welcome.php'));
}

$mode      = input_str($_GET['mode'] ?? '') === 'signup' ? 'signup' : 'signin';
$pageTitle = $mode === 'signup' ? 'Create Account' : 'Sign In';
$authError = input_str($_SESSION['auth_error'] ?? '');
$oldStash  = $_SESSION['auth_old'] ?? [];
$old       = [
    'username' => input_str(is_array($oldStash) ? ($oldStash['username'] ?? '') : ''),
    'email'    => input_str(is_array($oldStash) ? ($oldStash['email'] ?? '') : ''),
];
unset($_SESSION['auth_error'], $_SESSION['auth_old']);
$signInUrl = url('sign.php' . ($next ? '?next=' . urlencode($next) : ''));
$signUpUrl = url('sign.php?mode=signup' . ($next ? '&next=' . urlencode($next) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#B54A33">
<link rel="icon" type="image/png" href="<?= url('img/logo1.png') ?>">
<link rel="preload" as="font" type="font/woff2" href="<?= url('assets/fonts/playfair-display-latin.woff2') ?>" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="<?= url('assets/fonts/poppins-400-latin.woff2') ?>" crossorigin>
<link rel="stylesheet" href="<?= e(asset_url('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('assets/vendor/fontawesome/css/all.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('css/auth.css')) ?>">
</head>
<body class="auth-body" data-base-url="<?= e(BASE_URL) ?>">

<a class="skip-link" href="#main">Skip to form</a>
<div class="auth-card">
  <aside class="auth-panel" aria-label="About Food Paradise">
    <a href="<?= url('index.php') ?>" class="brand brand--light auth-brand" aria-label="<?= e(APP_NAME) ?> home">
      <img src="<?= url('img/logo-mark.png') ?>" alt="" class="brand__logo">
      <span class="brand__name">Food<em>Paradise</em></span>
    </a>
    <h1>Good food,<br>great people.</h1>
    <p>Join our community of foodies — save the recipes you love, follow new dishes and never miss a delicious idea.</p>
    <ul class="auth-panel__list">
      <li><i class="fa-solid fa-bowl-food"></i> Hundreds of tested recipes</li>
      <li><i class="fa-solid fa-heart"></i> Keep a collection of your favourites</li>
      <li><i class="fa-solid fa-video"></i> Video tutorials and articles</li>
    </ul>
    <a class="btn btn--light" href="<?= url('index.php') ?>">
      <i class="fa-solid fa-arrow-left"></i> Back to Home
    </a>
  </aside>

  <main class="auth-forms" id="main">
    <?= flash_render() ?>
    <?php if ($authError): ?>
      <div class="alert alert--error" role="alert"><?= e($authError) ?></div>
    <?php endif; ?>
    <?php if ($next && !$authError): ?>
      <p class="auth-next-note">Please sign in or create an account to continue.</p>
    <?php endif; ?>

    <nav class="auth-tabs" aria-label="Account access">
      <a class="auth-tab<?= $mode === 'signin' ? ' is-active' : '' ?>" href="<?= e($signInUrl) ?>"<?= $mode === 'signin' ? ' aria-current="page"' : '' ?>>Sign In</a>
      <a class="auth-tab<?= $mode === 'signup' ? ' is-active' : '' ?>" href="<?= e($signUpUrl) ?>"<?= $mode === 'signup' ? ' aria-current="page"' : '' ?>>Create Account</a>
    </nav>

    <?php if ($mode === 'signin'): ?>
      <form action="<?= url('login.php') ?>" method="POST" class="auth-form">
        <?= csrf_field() ?>
        <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
        <h2>Welcome back</h2>
        <p class="muted">Sign in to your account to continue.</p>
        <div class="form-group">
          <label for="login-identity">Username or email</label>
          <input type="text" id="login-identity" name="username" required maxlength="200" autofocus
                 value="<?= e($old['username']) ?>" autocomplete="username">
        </div>
        <div class="form-group">
          <label for="login-password">Password</label>
          <input type="password" id="login-password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn--primary btn--block">Sign In</button>
        <p class="auth-swap">New here? <a href="<?= e($signUpUrl) ?>">Create a free account</a></p>
      </form>
    <?php else: ?>
      <form action="<?= url('signup.php') ?>" method="POST" class="auth-form">
        <?= csrf_field() ?>
        <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
        <h2>Create account</h2>
        <p class="muted">Join Food Paradise — it takes less than a minute.</p>
        <div class="form-group">
          <label for="reg-username">Username</label>
          <input type="text" id="reg-username" name="username" required
                 value="<?= e($old['username']) ?>" autocomplete="username" minlength="3" maxlength="50"
                 pattern="[\p{L}\p{N}][\p{L}\p{N} ._\-]*" aria-describedby="reg-username-hint">
          <p class="form-hint" id="reg-username-hint">3–50 characters: letters, numbers, spaces, dots, dashes or underscores.</p>
        </div>
        <div class="form-group">
          <label for="reg-email">Email</label>
          <input type="email" id="reg-email" name="email" required
                 value="<?= e($old['email']) ?>" autocomplete="email" maxlength="200">
        </div>
        <div class="form-group">
          <label for="reg-password">Password</label>
          <input type="password" id="reg-password" name="password" required
                 autocomplete="new-password" minlength="8" maxlength="72">
          <p class="form-hint">At least 8 characters.</p>
        </div>
        <button type="submit" class="btn btn--primary btn--block">Create Account</button>
        <p class="auth-swap">Already a member? <a href="<?= e($signInUrl) ?>">Sign in instead</a></p>
      </form>
    <?php endif; ?>
  </main>
</div>

<script src="<?= e(asset_url('js/main.js')) ?>" defer></script>
</body>
</html>
