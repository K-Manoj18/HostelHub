<?php
/**
 * Student Hostel Application Page
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$profile = $profStmt->fetch();

$haStmt = $pdo->prepare(
    'SELECT ha.*, hr.room_number, hr.block_name, hr.room_type
     FROM hostel_applications ha
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     WHERE ha.user_id = ?
     ORDER BY ha.hostel_app_id DESC LIMIT 1'
);
$haStmt->execute([$userId]);
$hostelApp = $haStmt->fetch();

$roomTypes = getRoomTypeCatalog();

$pageTitle = 'Hostel Application';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($hostelApp): ?>
<div class="card shadow-xs mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-house-check me-2 text-teal"></i>Current Hostel Application</h5>
            <small class="text-muted">Reference No: <strong><?= e($hostelApp['application_no']) ?></strong></small>
        </div>
        <span class="badge fs-6 <?= e(statusBadgeClass($hostelApp['status'])) ?>"><?= e($hostelApp['status']) ?></span>
    </div>
    <div class="card-body">
        <div class="row g-3 small">
            <div class="col-md-3"><span class="text-muted d-block">Preferred Room Type</span><strong><?= e($hostelApp['preferred_room_type']) ?></strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Application Date</span><strong><?= e($hostelApp['application_date']) ?></strong></div>
            <div class="col-md-3">
                <span class="text-muted d-block">Allocated Room</span>
                <strong><?= !empty($hostelApp['room_number']) ? e($hostelApp['room_number'] . ' (' . $hostelApp['block_name'] . ')') : 'Awaiting Warden Allocation' ?></strong>
            </div>
            <div class="col-md-3">
                <span class="text-muted d-block">Approved Hostel Fee</span>
                <strong class="text-primary"><?= (float)$hostelApp['hostel_fee'] > 0 ? e(formatMoney((float)$hostelApp['hostel_fee'])) : 'Pending Approval' ?></strong>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!$hostelApp || $hostelApp['status'] === 'Rejected'): ?>
<div class="card shadow-xs">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">Apply for Hostel Accommodation</h5>
        <small class="text-muted">Choose your preferred room type and check live bed availability.</small>
    </div>
    <div class="card-body p-4">
        <form action="<?= e(url('actions/hostel-application-save.php')) ?>" method="POST" class="js-validate-form" novalidate>
            <?= csrfField() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-medium">Student Name</label>
                    <input type="text" class="form-control bg-light" value="<?= e($profile['full_name'] ?? $user['name']) ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium">Registration Number</label>
                    <input type="text" class="form-control bg-light" value="<?= e($profile['register_no'] ?? '') ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label for="preferredRoomType" class="form-label fw-medium">Preferred Room Type <span class="text-danger">*</span></label>
                    <select class="form-select" id="preferredRoomType" name="preferred_room_type" required>
                        <option value="">Select Room Type...</option>
                        <?php foreach ($roomTypes as $typeKey => $meta): ?>
                            <option value="<?= e($typeKey) ?>"><?= e($meta['label']) ?> — approx. <?= e(formatMoney($meta['rate'])) ?>/yr</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div id="roomTypeAvailabilityBox" class="w-100">
                        <span class="text-muted small">Select a room type to inspect live availability and fee rates.</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-between align-items-center">
                <a href="<?= e(url('student/rooms.php')) ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-building me-1"></i> Browse All Rooms
                </a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check2-square me-1"></i> Submit Hostel Application
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
