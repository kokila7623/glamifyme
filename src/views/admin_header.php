<?php
/** @var string $pageTitle */
/** @var string $active */
$admin = Auth::requireAdmin();
$item = static fn(string $key, string $path, string $label): string =>
    '<a href="' . e(url($path)) . '"' . ($active === $key ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?> | GlamifyMe Admin</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('/assets/images/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body class="admin">
<aside class="sidebar">
  <div class="brand">GlamifyMe <small>Admin</small></div>
  <p class="hello">Hello, <?= e($admin['username']) ?></p>
  <nav>
    <?= $item('dashboard', '/admin/', 'Dashboard') ?>
    <?= $item('users', '/admin/users.php', 'Users') ?>
    <?= $item('salons', '/admin/salons.php', 'Salons') ?>
    <?= $item('appointments', '/admin/appointments.php', 'Appointments') ?>
    <a href="<?= e(url('/')) ?>">View website</a>
  </nav>
  <form method="post" action="<?= e(url('/admin/logout.php')) ?>">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-light">Log out</button>
  </form>
</aside>
<main class="admin-main" id="main">
<h1><?= e($pageTitle) ?></h1>
<?php foreach (take_flashes() as $f): ?>
  <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
<?php endforeach; ?>
