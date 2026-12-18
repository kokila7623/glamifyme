<?php
declare(strict_types=1);
/**
 * Creates tables, loads starter data and (optionally) the first admin account.
 * Safe to run repeatedly:  php scripts/init_db.php
 * Admin account comes from ADMIN_USERNAME / ADMIN_PASSWORD (env or .env).
 */
require_once dirname(__DIR__) . '/src/helpers.php';
require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/Validator.php';

$pdo = Database::pdo();

foreach (['schema.sql', 'seed.sql'] as $file) {
    $sql = file_get_contents(dirname(__DIR__) . '/database/' . $file);
    $sql = preg_replace('/^\s*--.*$/m', '', (string)$sql);          // strip comment lines
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        $pdo->exec($statement);
    }
    echo "Applied database/$file\n";
}

$adminUser = (string)env('ADMIN_USERNAME', '');
$adminPass = (string)env('ADMIN_PASSWORD', '');
$existing  = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

if ($existing === 0 && $adminUser !== '' && $adminPass !== '') {
    if (Validator::username($adminUser) || Validator::password($adminPass)) {
        fwrite(STDERR, "ADMIN_USERNAME / ADMIN_PASSWORD do not meet the rules (password: 8+ chars, letters and numbers).\n");
        exit(1);
    }
    $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')
        ->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT)]);
    echo "Created admin account '$adminUser'\n";
} elseif ($existing === 0) {
    echo "No admin created: set ADMIN_USERNAME and ADMIN_PASSWORD, then run this script again.\n";
} else {
    echo "Admin account already exists - left unchanged.\n";
}
echo "Database ready.\n";
