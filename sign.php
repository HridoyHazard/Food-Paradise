<?php
/**
 * Combined sign-in / sign-up page.
 * The actual handlers live in login.php and signup.php.
 */
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(url('welcome.php'));
}

$mode      = ($_GET['mode'] ?? '') === 'signup' ? 'signup' : 'signin';
$authError = $_SESSION['auth_error'] ?? '';
$old       = $_SESSION['auth_old'] ?? ['username' => '', 'email' => ''];
unset($_SESSION['auth_error'], $_SESSION['auth_old']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign In &middot; <?= e(APP_NAME) ?></title>
<link rel="icon" type="image/png" href="<?= url('img/logo1.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('css/style.css') ?>">
<link rel="stylesheet" href="<?= url('css/auth.css') ?>">
</head>
<body class="auth-body">

<div class="auth-card">
  <div class="auth-panel">
    <a href="<?= url('index.php') ?>" class="brand brand--light">
      <img src="<?= url('img/logo1.png') ?>" alt="" class="brand__logo">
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
  </div>

  <div class="auth-forms">
    <?php if ($authError): ?>
      <div class="alert alert--error" role="alert"><?= e($authError) ?></div>
    <?php endif; ?>

    <div class="auth-tabs" role="tablist">
      <a class="auth-tab<?= $mode === 'signin' ? ' is-active' : '' ?>" href="<?= url('sign.php') ?>">Sign In</a>
      <a class="auth-tab<?= $mode === 'signup' ? ' is-active' : '' ?>" href="<?= url('sign.php?mode=signup') ?>">Create Account</a>
    </div>

    <?php if ($mode === 'signin'): ?>
      <form action="<?= url('login.php') ?>" method="POST" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <h2>Welcome back</h2>
        <p class="muted">Sign in to your account to continue.</p>
        <div class="form-group">
          <label for="login-identity">Username or email</label>
          <input type="text" id="login-identity" name="username" required autofocus
                 value="<?= e($old['username']) ?>" autocomplete="username">
        </div>
        <div class="form-group">
          <label for="login-password">Password</label>
          <input type="password" id="login-password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn--primary btn--block">Sign In</button>
        <p class="auth-swap">New here? <a href="<?= url('sign.php?mode=signup') ?>">Create a free account</a></p>
      </form>
    <?php else: ?>
      <form action="<?= url('signup.php') ?>" method="POST" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <h2>Create account</h2>
        <p class="muted">Join Food Paradise — it takes less than a minute.</p>
        <div class="form-group">
          <label for="reg-username">Username</label>
          <input type="text" id="reg-username" name="username" required
                 value="<?= e($old['username']) ?>" autocomplete="username" minlength="3" maxlength="50">
          <p class="form-hint">3–50 characters, visible to other foodies.</p>
        </div>
        <div class="form-group">
          <label for="reg-email">Email</label>
          <input type="email" id="reg-email" name="email" required
                 value="<?= e($old['email']) ?>" autocomplete="email" maxlength="200">
        </div>
        <div class="form-group">
          <label for="reg-password">Password</label>
          <input type="password" id="reg-password" name="password" required
                 autocomplete="new-password" minlength="8">
          <p class="form-hint">At least 8 characters.</p>
        </div>
        <button type="submit" class="btn btn--primary btn--block">Create Account</button>
        <p class="auth-swap">Already a member? <a href="<?= url('sign.php') ?>">Sign in instead</a></p>
      </form>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
