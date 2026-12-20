<?php
/**
 * Action: Admin Room CRUD (Create, Update, Safe Delete)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/rooms.php');
}

verifyCsrfOrFail();

$action = trim((string)($_POST['action'] ?? ''));

if ($action === 'delete') {
    $roomId = (int)($_POST['room_id'] ?? 0);
    if ($roomId <= 0) {
        setFlash('danger', 'Invalid room ID.');
        redirect('admin/rooms.php');
    }

    // Check active allocations in both occupied_beds and hostel_applications
    $chk = $pdo->prepare(
        "SELECT hr.occupied_beds,
                (SELECT COUNT(*) FROM hostel_applications ha WHERE ha.room_id = hr.room_id AND ha.status = 'Approved') AS active_apps
         FROM hostel_rooms hr WHERE hr.room_id = ? LIMIT 1"
    );
    $chk->execute([$roomId]);
    $row = $chk->fetch();

    if (!$row) {
        setFlash('danger', 'Room not found.');
        redirect('admin/rooms.php');
    }

    if ((int)$row['occupied_beds'] > 0 || (int)$row['active_apps'] > 0) {
        setFlash('danger', 'Cannot delete a room that has active student allocations.');
        redirect('admin/rooms.php');
    }

    $del = $pdo->prepare('DELETE FROM hostel_rooms WHERE room_id = ?');
    $del->execute([$roomId]);
    setFlash('success', 'Hostel room deleted successfully.');
    redirect('admin/rooms.php');
}

// Create or Update
$roomNumber = trim((string)($_POST['room_number'] ?? ''));
$blockName  = trim((string)($_POST['block_name'] ?? ''));
$roomType   = trim((string)($_POST['room_type'] ?? ''));
$capacity   = (int)($_POST['capacity'] ?? 0);
$hostelFee  = (float)($_POST['hostel_fee'] ?? 0);
$status     = trim((string)($_POST['status'] ?? 'Available'));

if ($roomNumber === '' || $blockName === '' || !in_array($roomType, ['Single', 'Double', 'Shared'], true)
    || $capacity < 1 || $hostelFee <= 0 || !in_array($status, ['Available', 'Full', 'Maintenance'], true)) {
    setFlash('danger', 'Please provide valid room details.');
    redirect('admin/rooms.php');
}

try {
    if ($action === 'create') {
        $ins = $pdo->prepare(
            'INSERT INTO hostel_rooms (room_number, block_name, room_type, capacity, occupied_beds, hostel_fee, status)
             VALUES (?, ?, ?, ?, 0, ?, ?)'
        );
        $ins->execute([$roomNumber, $blockName, $roomType, $capacity, $hostelFee, $status]);
        setFlash('success', "Room {$roomNumber} added successfully.");
    } elseif ($action === 'update') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $currStmt = $pdo->prepare('SELECT occupied_beds FROM hostel_rooms WHERE room_id = ? LIMIT 1');
        $currStmt->execute([$roomId]);
        $occ = $currStmt->fetchColumn();

        if ($occ === false) {
            setFlash('danger', 'Room not found.');
            redirect('admin/rooms.php');
        }
        if ($capacity < (int)$occ) {
            setFlash('danger', "Capacity cannot be lower than current occupied beds ({$occ}).");
            redirect('admin/rooms.php?edit_id=' . $roomId);
        }

        // Enforce Full if capacity reached and not Maintenance
        if ($status !== 'Maintenance') {
            $status = ((int)$occ >= $capacity) ? 'Full' : 'Available';
        }

        $upd = $pdo->prepare(
            'UPDATE hostel_rooms SET room_number = ?, block_name = ?, room_type = ?, capacity = ?, hostel_fee = ?, status = ? WHERE room_id = ?'
        );
        $upd->execute([$roomNumber, $blockName, $roomType, $capacity, $hostelFee, $status, $roomId]);
        setFlash('success', "Room {$roomNumber} updated successfully.");
    }
} catch (PDOException $e) {
    setFlash('danger', 'Room number already exists or database error occurred.');
}

redirect('admin/rooms.php');
