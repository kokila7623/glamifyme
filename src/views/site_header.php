<?php
/** @var string $pageTitle */
/** @var string $active */
$u = Auth::user();
$active ??= '';
$nav = static fn(string $key, string $path, string $label): string =>
    '<li><a href="' . e(url($path)) . '"' . ($active === $key ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a></li>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | GlamifyMe</title>
  <meta name="description" content="GlamifyMe - find and book beauty salons near you in Bengaluru.">
  <link rel="icon" type="image/svg+xml" href="<?= e(url('/assets/images/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body<?= !empty($bodyClass) ? ' class="' . e($bodyClass) . '"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <a class="brand" href="<?= e(url('/')) ?>">GlamifyMe</a>
  <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="nav">&#9776;</button>
  <nav id="nav" class="nav">
    <ul>
      <?= $nav('home', '/', 'Home') ?>
      <?= $nav('salons', '/salons.php', 'Salons') ?>
      <?= $nav('about', '/about.php', 'About') ?>
      <?php if ($u): ?>
        <?= $nav('mine', '/my-appointments.php', 'My bookings') ?>
        <li>
          <form method="post" action="<?= e(url('/logout.php')) ?>" class="inline">
            <?= csrf_field() ?>
            <button type="submit" class="link-btn">Log out (<?= e($u['username']) ?>)</button>
          </form>
        </li>
      <?php else: ?>
        <?= $nav('login', '/login.php', 'Log in') ?>
        <?= $nav('register', '/register.php', 'Sign up') ?>
      <?php endif; ?>
    </ul>
  </nav>
</header>
<main id="main">
<?php foreach (take_flashes() as $f): ?>
  <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
<?php endforeach; ?>
