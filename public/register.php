<?php
require __DIR__ . '/../src/bootstrap.php';

if (Auth::user()) {
    redirect('/');
}

$errors = [];
if (is_post()) {
    csrf_check();
    $username = post('username');
    $email = post('email');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    foreach ([Validator::username($username), Validator::email($email), Validator::password($password)] as $err) {
        if ($err) {
            $errors[] = $err;
        }
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        try {
            $id = Auth::register($username, $email, $password);
            Auth::loginUser($id);
            flash('success', 'Welcome to GlamifyMe, ' . $username . '! Your account is ready.');
            redirect('/salons.php');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}

$pageTitle = 'Create account';
$active = 'register';
$bodyClass = 'auth-page';
include ROOT . '/src/views/site_header.php';
?>
<section class="auth-card">
  <h1>Create account</h1>
  <?php foreach ($errors as $err): ?><div class="flash flash-error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label>Username<input type="text" name="username" value="<?= old('username') ?>" required autocomplete="username" maxlength="30"></label>
    <label>Email<input type="email" name="email" value="<?= old('email') ?>" required autocomplete="email" maxlength="120"></label>
    <label>Password<input type="password" name="password" required autocomplete="new-password" minlength="8" maxlength="72">
      <small>At least 8 characters with a letter and a number.</small></label>
    <label>Confirm password<input type="password" name="confirm" required autocomplete="new-password"></label>
    <button class="btn btn-primary btn-block" type="submit">Sign up</button>
  </form>
  <p class="center">Already have an account? <a href="<?= e(url('/login.php')) ?>">Log in</a></p>
</section>
<?php include ROOT . '/src/views/site_footer.php'; ?>
