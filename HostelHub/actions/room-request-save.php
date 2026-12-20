<?php
/**
 * Action: Save Student Room Change Request
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/room-request.php');
}

verifyCsrfOrFail();

$currentAlloc = getStudentAllocatedRoom($pdo, $userId);
if (!$currentAlloc) {
    setFlash('danger', 'You do not have an active room allocation.');
    redirect('student/room-request.php');
}

$requestedRoomId = (int)($_POST['requested_room_id'] ?? 0);
$reason = trim((string)($_POST['reason'] ?? ''));

if ($requestedRoomId <= 0 || $requestedRoomId === (int)$currentAlloc['room_id'] || $reason === '') {
    setFlash('danger', 'Please select a valid target room and provide a reason.');
    redirect('student/room-request.php');
}

// Verify requested room exists and is available
$rmStmt = $pdo->prepare("SELECT room_id FROM hostel_rooms WHERE room_id = ? AND status = 'Available' AND occupied_beds < capacity LIMIT 1");
$rmStmt->execute([$requestedRoomId]);
if (!$rmStmt->fetchColumn()) {
    setFlash('danger', 'Selected target room is no longer available.');
    redirect('student/room-request.php');
}

// Prevent multiple pending requests simultaneously
$pendStmt = $pdo->prepare("SELECT 1 FROM room_requests WHERE user_id = ? AND status = 'Pending' LIMIT 1");
$pendStmt->execute([$userId]);
if ($pendStmt->fetchColumn()) {
    setFlash('warning', 'You already have a pending room change request awaiting warden review.');
    redirect('student/room-request.php');
}

$refNo = generateReferenceNo('REQ');
$ins = $pdo->prepare(
    'INSERT INTO room_requests (user_id, current_room_id, requested_room_id, request_ref_no, reason, status)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$ins->execute([$userId, (int)$currentAlloc['room_id'], $requestedRoomId, $refNo, $reason, 'Pending']);

setFlash('success', "Room change request submitted! Reference No: {$refNo}");
redirect('student/room-request.php');
