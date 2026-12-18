<?php
require __DIR__ . '/../src/bootstrap.php';

if (is_post()) {
    csrf_check();
    Auth::logoutUser();
    session_start();
    flash('info', 'You have been logged out.');
}
redirect('/');
