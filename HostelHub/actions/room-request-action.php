<?php
/**
 * Action: Approve or Reject Room Change Request (Transactional Occupancy Update)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('warden/room-requests.php');
}

verifyCsrfOrFail();

$requestId = (int)($_POST['request_id'] ?? 0);
$action    = trim((string)($_POST['action'] ?? ''));

if ($requestId <= 0 || !in_array($action, ['Approved', 'Rejected'], true)) {
    setFlash('danger', 'Invalid room change request action.');
    redirect('warden/room-requests.php');
}

if ($action === 'Rejected') {
    $stmt = $pdo->prepare("UPDATE room_requests SET status = 'Rejected' WHERE request_id = ? AND status = 'Pending'");
    $stmt->execute([$requestId]);
    setFlash('success', 'Room change request has been rejected.');
    redirect('warden/room-requests.php');
}

try {
    $pdo->beginTransaction();

    $reqStmt = $pdo->prepare('SELECT * FROM room_requests WHERE request_id = ? FOR UPDATE');
    $reqStmt->execute([$requestId]);
    $req = $reqStmt->fetch();

    if (!$req || $req['status'] !== 'Pending' || empty($req['requested_room_id'])) {
        $pdo->rollBack();
        setFlash('danger', 'Request is invalid, already processed, or missing target room.');
        redirect('warden/room-requests.php');
    }

    $currRoomId = (int)$req['current_room_id'];
    $newRoomId  = (int)$req['requested_room_id'];

    // Lock both rooms in consistent order to prevent deadlocks
    $firstId  = min($currRoomId, $newRoomId);
    $secondId = max($currRoomId, $newRoomId);
    $lockStmt = $pdo->prepare('SELECT * FROM hostel_rooms WHERE room_id IN (?, ?) ORDER BY room_id ASC FOR UPDATE');
    $lockStmt->execute([$firstId, $secondId]);
    $rooms = [];
    foreach ($lockStmt->fetchAll() as $rm) {
        $rooms[(int)$rm['room_id']] = $rm;
    }

    if (!isset($rooms[$currRoomId], $rooms[$newRoomId])) {
        $pdo->rollBack();
        setFlash('danger', 'Current or requested room record not found.');
        redirect('warden/room-requests.php');
    }

    $newRoom  = $rooms[$newRoomId];
    $currRoom = $rooms[$currRoomId];

    if ($newRoom['status'] === 'Maintenance' || (int)$newRoom['occupied_beds'] >= (int)$newRoom['capacity']) {
        $pdo->rollBack();
        setFlash('danger', 'Cannot approve: requested room ' . $newRoom['room_number'] . ' has no available capacity.');
        redirect('warden/room-requests.php');
    }

    // Update student's active approved hostel application
    $updHa = $pdo->prepare(
        "UPDATE hostel_applications
         SET room_id = ?, hostel_fee = ?
         WHERE user_id = ? AND status = 'Approved' AND room_id = ?"
    );
    $updHa->execute([$newRoomId, (float)$newRoom['hostel_fee'], (int)$req['user_id'], $currRoomId]);

    // Decrement old room occupancy
    $currOcc = max(0, (int)$currRoom['occupied_beds'] - 1);
    $currStatus = ($currRoom['status'] === 'Maintenance') ? 'Maintenance' : ($currOcc >= (int)$currRoom['capacity'] ? 'Full' : 'Available');
    $pdo->prepare('UPDATE hostel_rooms SET occupied_beds = ?, status = ? WHERE room_id = ?')
        ->execute([$currOcc, $currStatus, $currRoomId]);

    // Increment new room occupancy
    $newOcc = (int)$newRoom['occupied_beds'] + 1;
    $newStatus = ($newOcc >= (int)$newRoom['capacity']) ? 'Full' : 'Available';
    $pdo->prepare('UPDATE hostel_rooms SET occupied_beds = ?, status = ? WHERE room_id = ?')
        ->execute([$newOcc, $newStatus, $newRoomId]);

    // Mark request Approved
    $pdo->prepare("UPDATE room_requests SET status = 'Approved' WHERE request_id = ?")
        ->execute([$requestId]);

    $pdo->commit();
    setFlash('success', "Room transfer approved! Student moved from {$currRoom['room_number']} to {$newRoom['room_number']}.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Could not complete room transfer due to a server error.');
}

redirect('warden/room-requests.php');
