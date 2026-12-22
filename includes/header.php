<?php
/**
 * Public site header. Expects optional $pageTitle, $bodyClass and $activeNav
 * ('home' | 'recipes' | 'gallery' | 'services').
 */
$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
$activeNav = $activeNav ?? '';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
<meta name="description" content="Food Paradise — recipes, articles and food culture from around the world. Learn to cook delicious meals with less stress and more joy.">
<link rel="icon" type="image/png" href="<?= url('img/logo1.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="<?= url('css/style.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">

<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header" id="siteHeader">
  <div class="container site-header__inner">
    <a href="<?= url('index.php') ?>" class="brand" aria-label="<?= e(APP_NAME) ?> home">
      <img src="<?= url('img/logo-mark.png') ?>" alt="" class="brand__logo" width="120" height="54">
      <span class="brand__name">Food<em>Paradise</em></span>
    </a>

    <nav class="nav" id="siteNav" aria-label="Main navigation">
      <a href="<?= url('index.php') ?>#home"<?= $activeNav === 'home' ? ' class="is-active" aria-current="page"' : '' ?>>Home</a>
      <a href="<?= url('recipes.php') ?>"<?= $activeNav === 'recipes' ? ' class="is-active" aria-current="page"' : '' ?>>Recipes</a>
      <a href="<?= url('gallery.php') ?>"<?= $activeNav === 'gallery' ? ' class="is-active" aria-current="page"' : '' ?>>Gallery</a>
      <a href="<?= url('services.php') ?>"<?= $activeNav === 'services' ? ' class="is-active" aria-current="page"' : '' ?>>Services</a>
      <a href="<?= url('index.php') ?>#about">About</a>
      <a href="<?= url('index.php') ?>#contact">Contact</a>
      <?php if (!$user): ?>
        <div class="nav__auth">
          <a class="btn btn--ghost btn--sm" href="<?= url('sign.php') ?>">Sign In</a>
          <a class="btn btn--primary btn--sm" href="<?= url('sign.php?mode=signup') ?>">Join Free</a>
        </div>
      <?php endif; ?>
    </nav>

    <div class="site-header__actions">
      <?php if ($user): ?>
        <div class="dropdown">
          <button class="dropdown__toggle btn btn--ghost" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="userMenu">
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <span class="dropdown__label"><?= e($user['username']) ?></span>
            <i class="fa-solid fa-chevron-down dropdown__chevron" aria-hidden="true"></i>
          </button>
          <div class="dropdown__menu" id="userMenu">
            <a href="<?= url('profile.php') ?>"><i class="fa-solid fa-id-card" aria-hidden="true"></i> My Profile</a>
            <a href="<?= url('welcome.php') ?>"><i class="fa-solid fa-kitchen-set" aria-hidden="true"></i> My Kitchen</a>
            <?php if ($user['role'] === 'admin'): ?>
              <a href="<?= url('admin/index.php') ?>"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i> Admin Dashboard</a>
            <?php endif; ?>
            <form method="POST" action="<?= url('logout.php') ?>" class="logout-form">
              <?= csrf_field() ?>
              <button type="submit"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Logout</button>
            </form>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= url('sign.php') ?>" class="btn btn--ghost">Sign In</a>
        <a href="<?= url('sign.php?mode=signup') ?>" class="btn btn--primary">Join Free</a>
      <?php endif; ?>

      <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle menu" aria-expanded="false" aria-controls="siteNav">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>

<main id="main">
<div class="flash-wrap container"><?= flash_render() ?><?= content_tables_ready() ? '' : upgrade_notice() ?></div>
