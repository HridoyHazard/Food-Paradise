<?php
/**
 * Public site header. Expects optional $pageTitle, $bodyClass and $activeNav
 * ('home' | 'recipes' | 'gallery' | 'services').
 */
$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
$activeNav = $activeNav ?? '';
$metaDescription = $metaDescription ?? 'Food Paradise — recipes, articles and food culture from around the world. Learn to cook delicious meals with less stress and more joy.';
$preloadImage = $preloadImage ?? '';
$preloadSizes = $preloadSizes ?? '100vw';
$user = current_user();
$preloadSet = $preloadImage !== '' ? image_srcset_list($preloadImage) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
<meta name="description" content="<?= e($metaDescription) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="theme-color" content="#B54A33">
<noscript><link rel="stylesheet" href="<?= e(asset_url('css/nojs.css')) ?>"></noscript>
<link rel="icon" type="image/png" href="<?= url('img/logo1.png') ?>">
<?php if ($preloadImage !== ''): ?>
  <link rel="preload" as="image" href="<?= e(image_url($preloadImage)) ?>"<?= $preloadSet !== '' ? ' imagesrcset="' . e($preloadSet) . '" imagesizes="' . e($preloadSizes) . '"' : '' ?> fetchpriority="high">
<?php endif; ?>
<link rel="preload" as="font" type="font/woff2" href="<?= url('assets/fonts/playfair-display-latin.woff2') ?>" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="<?= url('assets/fonts/poppins-400-latin.woff2') ?>" crossorigin>
<link rel="stylesheet" href="<?= e(asset_url('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('assets/vendor/fontawesome/css/all.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>" data-base-url="<?= e(BASE_URL) ?>">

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
        <a class="nav__auth" href="<?= url('sign.php') ?>">Sign In</a>
        <a class="nav__auth nav__auth--primary" href="<?= url('sign.php?mode=signup') ?>">Create free account</a>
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

      <button class="nav-toggle" id="navToggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="siteNav">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>

<main id="main">
<div class="flash-wrap container"><?= flash_render() ?><?= content_tables_ready() ? '' : upgrade_notice() ?></div>
