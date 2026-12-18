<?php
require __DIR__ . '/../../src/bootstrap.php';

if (is_post()) {
    csrf_check();
    Auth::logoutAdmin();
}
redirect('/admin/login.php');
