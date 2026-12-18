<?php
require __DIR__ . '/../../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

$salonId = (int)($_GET['salon_id'] ?? 0);
$date = (string)($_GET['date'] ?? '');
if ($salonId < 1 || Validator::date($date)) {
    json_response(['error' => 'salon_id and a valid date (YYYY-MM-DD, today or later) are required'], 400);
}

$booked = Appointments::bookedSlots($salonId, $date);
$now = new DateTimeImmutable('now');
$available = array_values(array_filter(
    Validator::slots(),
    static fn(string $s): bool => !in_array($s, $booked, true) && Validator::notInPast($date, $s, $now) === null
));
json_response(['salon_id' => $salonId, 'date' => $date, 'booked' => $booked, 'available' => $available]);
