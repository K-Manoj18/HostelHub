<?php
/**
 * Action: Transactional Room Allocation (Checks Capacity & Updates Occupancy)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('warden/room-allocation.php');
}

verifyCsrfOrFail();

$appId  = (int)($_POST['hostel_app_id'] ?? 0);
$roomId = (int)($_POST['room_id'] ?? 0);

if ($appId <= 0 || $roomId <= 0) {
    setFlash('danger', 'Please select both a hostel application and a valid room.');
    redirect('warden/room-allocation.php');
}

try {
    $pdo->beginTransaction();

    // Lock application row
    $appStmt = $pdo->prepare('SELECT * FROM hostel_applications WHERE hostel_app_id = ? FOR UPDATE');
    $appStmt->execute([$appId]);
    $app = $appStmt->fetch();

    if (!$app || $app['status'] === 'Rejected' || !empty($app['room_id'])) {
        $pdo->rollBack();
        setFlash('danger', 'This application is invalid, rejected, or already has an allocated room.');
        redirect('warden/room-allocation.php');
    }

    // Lock room row
    $roomStmt = $pdo->prepare('SELECT * FROM hostel_rooms WHERE room_id = ? FOR UPDATE');
    $roomStmt->execute([$roomId]);
    $room = $roomStmt->fetch();

    if (!$room) {
        $pdo->rollBack();
        setFlash('danger', 'Selected hostel room does not exist.');
        redirect('warden/room-allocation.php');
    }

    if ($room['status'] === 'Maintenance') {
        $pdo->rollBack();
        setFlash('danger', 'Room ' . $room['room_number'] . ' is currently under maintenance and cannot be allocated.');
        redirect('warden/room-allocation.php');
    }

    if ((int)$room['occupied_beds'] >= (int)$room['capacity']) {
        $pdo->rollBack();
        setFlash('danger', 'Allocation rejected: Room ' . $room['room_number'] . ' is already at full capacity.');
        redirect('warden/room-allocation.php');
    }

    // Update application
    $updApp = $pdo->prepare(
        "UPDATE hostel_applications
         SET room_id = ?, status = 'Approved', hostel_fee = ?
         WHERE hostel_app_id = ?"
    );
    $updApp->execute([$roomId, (float)$room['hostel_fee'], $appId]);

    // Update room occupancy and status
    $newOccupied = (int)$room['occupied_beds'] + 1;
    $newStatus = ($newOccupied >= (int)$room['capacity']) ? 'Full' : 'Available';
    $updRoom = $pdo->prepare('UPDATE hostel_rooms SET occupied_beds = ?, status = ? WHERE room_id = ?');
    $updRoom->execute([$newOccupied, $newStatus, $roomId]);

    $pdo->commit();
    setFlash('success', "Room {$room['room_number']} allocated successfully to application {$app['application_no']}!");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Room allocation failed due to a database error.');
}

redirect('warden/room-allocation.php');
