<?php
/**
 * Action (AJAX): Retrieve Filtered Hostel Rooms & Availability
 */
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$block    = trim((string)($_GET['block'] ?? ''));
$roomType = trim((string)($_GET['room_type'] ?? ''));
$status   = trim((string)($_GET['status'] ?? ''));

$sql = 'SELECT room_id, room_number, block_name, room_type, capacity, occupied_beds, hostel_fee, status
        FROM hostel_rooms WHERE 1=1';
$params = [];

if ($block !== '') {
    $sql .= ' AND block_name = ?';
    $params[] = $block;
}
if ($roomType !== '') {
    $sql .= ' AND room_type = ?';
    $params[] = $roomType;
}
if ($status !== '') {
    $sql .= ' AND status = ?';
    $params[] = $status;
}

$sql .= ' ORDER BY block_name ASC, room_number ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

jsonResponse(true, 'Rooms loaded.', ['rooms' => $rooms]);
