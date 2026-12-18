<?php
require __DIR__ . '/../../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

$q = trim((string)($_GET['q'] ?? ''));
if (str_len($q) > 60) {
    json_response(['error' => 'Search text is too long'], 400);
}
$like = '%' . addcslashes($q, '%_\\') . '%';
$st = Database::pdo()->prepare(
    'SELECT id, name, location, address, image FROM salons WHERE name LIKE ? OR location LIKE ? ORDER BY name'
);
$st->execute([$like, $like]);
$rows = $st->fetchAll();
foreach ($rows as &$r) {
    $r['id'] = (int)$r['id'];
}
json_response(['count' => count($rows), 'salons' => $rows]);
