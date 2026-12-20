<?php
/**
 * Warden: Room Allocation & Live Room Occupancy Management
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

$selectedAppId = (int)($_GET['app_id'] ?? 0);

// Applications needing allocation
$pendingApps = $pdo->query(
    "SELECT ha.hostel_app_id, ha.application_no, ha.preferred_room_type, ha.status,
            u.name AS student_name, sp.register_no
     FROM hostel_applications ha
     INNER JOIN users u ON ha.user_id = u.user_id
     LEFT JOIN student_profiles sp ON ha.user_id = sp.user_id
     WHERE ha.room_id IS NULL AND ha.status IN ('Pending', 'Approved')
     ORDER BY ha.hostel_app_id ASC"
)->fetchAll();

// All rooms for occupancy table & selection
$allRooms = $pdo->query('SELECT * FROM hostel_rooms ORDER BY block_name ASC, room_number ASC')->fetchAll();

$pageTitle = 'Room Allocation & Occupancy';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-door-open-fill me-2 text-primary"></i>Allocate Room to Student</h6>
            </div>
            <div class="card-body p-4">
                <?php if (empty($pendingApps)): ?>
                    <div class="alert alert-light border text-muted small mb-0">
                        All pending/approved hostel applications currently have rooms assigned.
                    </div>
                <?php else: ?>
                    <form action="<?= e(url('actions/room-allocation.php')) ?>" method="POST" class="js-validate-form" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="allocAppId" class="form-label fw-medium">Select Student Application <span class="text-danger">*</span></label>
                            <select class="form-select" id="allocAppId" name="hostel_app_id" required>
                                <option value="">Choose application...</option>
                                <?php foreach ($pendingApps as $pa): ?>
                                    <option value="<?= (int)$pa['hostel_app_id'] ?>" <?= $selectedAppId === (int)$pa['hostel_app_id'] ? 'selected' : '' ?>>
                                        <?= e($pa['application_no']) ?> — <?= e($pa['student_name']) ?> (Pref: <?= e($pa['preferred_room_type']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="allocRoomId" class="form-label fw-medium">Select Available Room <span class="text-danger">*</span></label>
                            <select class="form-select" id="allocRoomId" name="room_id" required>
                                <option value="">Choose room...</option>
                                <?php foreach ($allRooms as $rm): ?>
                                    <?php
                                    $free = (int)$rm['capacity'] - (int)$rm['occupied_beds'];
                                    $isAvail = ($rm['status'] === 'Available' && $free > 0);
                                    ?>
                                    <option value="<?= (int)$rm['room_id'] ?>" <?= !$isAvail ? 'disabled' : '' ?>>
                                        <?= e($rm['room_number']) ?> — <?= e($rm['block_name']) ?> (<?= e($rm['room_type']) ?> | <?= $free ?>/<?= (int)$rm['capacity'] ?> free | <?= e(formatMoney((float)$rm['hostel_fee'])) ?>) <?= !$isAvail ? '[' . e($rm['status']) . ']' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Rooms that are Full or under Maintenance cannot be allocated.</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Approve &amp; Allocate Room
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-building me-2 text-teal"></i>Room Occupancy &amp; Status</h6>
                <span class="small text-muted"><?= count($allRooms) ?> Total Rooms</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Block</th>
                                <th>Type</th>
                                <th>Occupancy</th>
                                <th>Fee</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allRooms as $rm): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($rm['room_number']) ?></td>
                                <td class="small"><?= e($rm['block_name']) ?></td>
                                <td class="small"><?= e($rm['room_type']) ?></td>
                                <td class="small">
                                    <strong><?= (int)$rm['occupied_beds'] ?></strong> / <?= (int)$rm['capacity'] ?> beds
                                </td>
                                <td class="small"><?= e(formatMoney((float)$rm['hostel_fee'])) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($rm['status'])) ?>"><?= e($rm['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
