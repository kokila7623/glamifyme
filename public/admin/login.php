<?php
require __DIR__ . '/../../src/bootstrap.php';

if (Auth::admin()) {
    redirect('/admin/');
}

$error = null;
if (is_post()) {
    csrf_check();
    $username = post('username');
    $password = (string)($_POST['password'] ?? '');

    if (Auth::tooManyAttempts('admin:' . $username)) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $admin = Auth::attemptAdmin($username, $password);
        if ($admin) {
            Auth::clearFailures('admin:' . $username);
            Auth::loginAdmin((int)$admin['id']);
            redirect('/admin/');
        }
        Auth::recordFailure('admin:' . $username);
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin login | GlamifyMe</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('/assets/images/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body class="auth-page">
<section class="auth-card">
  <h1>Admin login</h1>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Username<input type="text" name="username" required autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
  </form>
  <p class="center"><a href="<?= e(url('/')) ?>">&larr; Back to website</a></p>
</section>
</body>
</html>
