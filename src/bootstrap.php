<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));

require_once ROOT . '/src/helpers.php';
require_once ROOT . '/src/Database.php';
require_once ROOT . '/src/Validator.php';
require_once ROOT . '/src/Auth.php';
require_once ROOT . '/src/Appointments.php';
require_once ROOT . '/src/Notifier.php';
require_once ROOT . '/src/catalog.php';

$debug = filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set((string)env('APP_TIMEZONE', 'Asia/Kolkata'));

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self'; "
        . "style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('glamify_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();

    set_exception_handler(function (Throwable $ex) use ($debug): void {
        error_log('GlamifyMe error: ' . $ex);
        http_response_code(500);
        echo $debug
            ? '<pre>' . e((string)$ex) . '</pre>'
            : '<h1>Something went wrong</h1><p>Please try again in a moment.</p>';
    });
}
