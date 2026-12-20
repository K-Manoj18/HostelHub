<?php
/**
 * Student Room Change Request Page
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$currentAlloc = getStudentAllocatedRoom($pdo, $userId);

$availableRooms = [];
if ($currentAlloc) {
    $availStmt = $pdo->prepare(
        "SELECT room_id, room_number, block_name, room_type, capacity, occupied_beds, hostel_fee
         FROM hostel_rooms
         WHERE status = 'Available' AND occupied_beds < capacity AND room_id != ?
         ORDER BY block_name ASC, room_number ASC"
    );
    $availStmt->execute([$currentAlloc['room_id']]);
    $availableRooms = $availStmt->fetchAll();
}

$reqStmt = $pdo->prepare(
    'SELECT rr.*, cr.room_number AS curr_room, cr.block_name AS curr_block,
            nr.room_number AS req_room, nr.block_name AS req_block
     FROM room_requests rr
     INNER JOIN hostel_rooms cr ON rr.current_room_id = cr.room_id
     LEFT JOIN hostel_rooms nr ON rr.requested_room_id = nr.room_id
     WHERE rr.user_id = ?
     ORDER BY rr.request_id DESC'
);
$reqStmt->execute([$userId]);
$requests = $reqStmt->fetchAll();

$pageTitle = 'Room Change Request';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Request Room Change</h6>
            </div>
            <div class="card-body p-4">
                <?php if (!$currentAlloc): ?>
                    <div class="alert alert-warning border-0 small mb-0">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        You must have an allocated hostel room before submitting a room change request.
                    </div>
                <?php else: ?>
                    <form action="<?= e(url('actions/room-request-save.php')) ?>" method="POST" class="js-validate-form" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Current Allocated Room</label>
                            <input type="text" class="form-control bg-light"
                                   value="<?= e($currentAlloc['room_number'] . ' — ' . $currentAlloc['block_name'] . ' (' . $currentAlloc['room_type'] . ')') ?>" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="requestedRoomId" class="form-label fw-medium">Requested New Room <span class="text-danger">*</span></label>
                            <select class="form-select" id="requestedRoomId" name="requested_room_id" required>
                                <option value="">Select an available room...</option>
                                <?php foreach ($availableRooms as $rm): ?>
                                    <?php $free = (int)$rm['capacity'] - (int)$rm['occupied_beds']; ?>
                                    <option value="<?= (int)$rm['room_id'] ?>">
                                        <?= e($rm['room_number']) ?> — <?= e($rm['block_name']) ?> (<?= e($rm['room_type']) ?>, <?= $free ?> free, <?= e(formatMoney((float)$rm['hostel_fee'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="reqReason" class="form-label fw-medium">Reason for Room Change <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="reqReason" name="reason" rows="3" placeholder="Explain why you are requesting a room transfer..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-send me-1"></i> Submit Room Change Request
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-teal"></i>My Room Change Requests</h6>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($requests)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Ref No</th>
                                <th>Current</th>
                                <th>Requested</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $r): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($r['request_ref_no']) ?></td>
                                <td class="small"><?= e($r['curr_room']) ?></td>
                                <td class="small"><?= e($r['req_room'] ?? 'Any') ?></td>
                                <td class="small"><?= e($r['reason']) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-4 text-center text-muted small">No room change requests submitted yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
