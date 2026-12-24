<?php
/**
 * Admin layout header. Expects $pageTitle and $active (sidebar key).
 */
$pageTitle = $pageTitle ?? 'Dashboard';
$active    = $active ?? '';
$adminUser = require_admin();

$adminBadges = content_tables_ready()
    ? db_one(
        "SELECT (SELECT COUNT(*) FROM service_bookings WHERE status = 'pending') AS pending,
                (SELECT COUNT(*) FROM contact_messages WHERE is_read = 0) AS unread"
    )
    : null;
$pendingBookings = (int) ($adminBadges['pending'] ?? 0);
$unread          = (int) ($adminBadges['unread'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> &middot; Admin &middot; <?= e(APP_NAME) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="<?= url('img/logo1.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="<?= url('css/style.css') ?>">
<link rel="stylesheet" href="<?= url('css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="admin-shell">

  <aside class="admin-sidebar" id="adminSidebar">
    <button type="button" class="admin-sidebar__close" id="adminSidebarClose" aria-label="Close menu">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <a href="<?= url('admin/index.php') ?>" class="brand">
      <img src="<?= url('img/logo-mark.png') ?>" alt="" class="brand__logo" width="120" height="54">
      <span class="brand__name">Food<em>Paradise</em></span>
    </a>
    <p class="admin-sidebar__role"><i class="fa-solid fa-shield-halved"></i> Administrator</p>

    <nav class="admin-nav">
      <a href="<?= url('admin/index.php') ?>"    class="<?= $active === 'dashboard' ? 'is-active' : '' ?>"<?= $active === 'dashboard' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
      <a href="<?= url('admin/recipes.php') ?>"  class="<?= $active === 'recipes'  ? 'is-active' : '' ?>"<?= $active === 'recipes' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-bowl-food"></i> Recipes</a>
      <a href="<?= url('admin/gallery.php') ?>"  class="<?= $active === 'gallery'  ? 'is-active' : '' ?>"<?= $active === 'gallery' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-camera"></i> Gallery</a>
      <a href="<?= url('admin/services.php') ?>" class="<?= $active === 'services' ? 'is-active' : '' ?>"<?= $active === 'services' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-bell-concierge"></i> Services</a>
      <a href="<?= url('admin/bookings.php') ?>" class="<?= $active === 'bookings' ? 'is-active' : '' ?>"<?= $active === 'bookings' ? ' aria-current="page"' : '' ?>><i class="fa-regular fa-calendar-check"></i> Bookings
        <?php if ($pendingBookings): ?><span class="admin-nav__badge"><?= $pendingBookings > 99 ? '99+' : $pendingBookings ?></span><?php endif; ?>
      </a>
      <a href="<?= url('admin/messages.php') ?>" class="<?= $active === 'messages' ? 'is-active' : '' ?>"<?= $active === 'messages' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-envelope"></i> Messages
        <?php if ($unread): ?><span class="admin-nav__badge"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?>
      </a>
      <a href="<?= url('admin/users.php') ?>"    class="<?= $active === 'users'    ? 'is-active' : '' ?>"<?= $active === 'users' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-users"></i> Users</a>
    </nav>

    <div class="admin-sidebar__footer">
      <a href="<?= url('index.php') ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Site</a>
      <form method="POST" action="<?= url('logout.php') ?>" class="logout-form">
        <?= csrf_field() ?>
        <button type="submit"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <button class="admin-menu-toggle" id="adminMenuToggle" type="button" aria-label="Toggle sidebar" aria-expanded="false">
        <i class="fa-solid fa-bars"></i>
      </button>
      <h1><?= e($pageTitle) ?></h1>
      <div class="admin-topbar__user">
        <i class="fa-solid fa-circle-user"></i> <?= e($adminUser['username']) ?>
      </div>
    </header>

    <main class="admin-content">
      <div class="flash-wrap"><?= flash_render() ?></div>
