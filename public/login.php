<?php
require __DIR__ . '/../src/bootstrap.php';

$next = Validator::safePath($_GET['next'] ?? $_POST['next'] ?? null, '/salons.php');
if (Auth::user()) {
    redirect($next);
}

$error = null;
if (is_post()) {
    csrf_check();
    $login = post('username');
    $password = (string)($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } elseif (Auth::tooManyAttempts('user:' . $login)) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $user = Auth::attemptUser($login, $password);
        if ($user) {
            Auth::clearFailures('user:' . $login);
            Auth::loginUser((int)$user['id']);
            flash('success', 'Welcome back, ' . $user['username'] . '!');
            redirect($next);
        }
        Auth::recordFailure('user:' . $login);
        $error = 'Invalid username or password.';
    }
}

$pageTitle = 'Log in';
$active = 'login';
$bodyClass = 'auth-page';
include ROOT . '/src/views/site_header.php';
?>
<section class="auth-card">
  <h1>Log in to GlamifyMe</h1>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Username or email<input type="text" name="username" value="<?= old('username') ?>" required autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
  </form>
  <p class="center">New here? <a href="<?= e(url('/register.php')) ?>">Create an account</a></p>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
