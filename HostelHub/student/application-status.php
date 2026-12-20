<?php
/**
 * Student Unified Application & Request Status Tracker
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$admissions = $pdo->prepare('SELECT * FROM admissions WHERE user_id = ? ORDER BY admission_id DESC');
$admissions->execute([$userId]);
$admissionRows = $admissions->fetchAll();

$hostelApps = $pdo->prepare(
    'SELECT ha.*, hr.room_number, hr.block_name, hr.room_type
     FROM hostel_applications ha
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     WHERE ha.user_id = ?
     ORDER BY ha.hostel_app_id DESC'
);
$hostelApps->execute([$userId]);
$hostelRows = $hostelApps->fetchAll();

$payments = $pdo->prepare('SELECT * FROM fee_payments WHERE user_id = ? ORDER BY payment_id DESC');
$payments->execute([$userId]);
$paymentRows = $payments->fetchAll();

$leaves = $pdo->prepare('SELECT * FROM leave_applications WHERE user_id = ? ORDER BY leave_id DESC');
$leaves->execute([$userId]);
$leaveRows = $leaves->fetchAll();

$roomReqs = $pdo->prepare(
    'SELECT rr.*, cr.room_number AS curr_room, cr.block_name AS curr_block,
            nr.room_number AS req_room, nr.block_name AS req_block
     FROM room_requests rr
     INNER JOIN hostel_rooms cr ON rr.current_room_id = cr.room_id
     LEFT JOIN hostel_rooms nr ON rr.requested_room_id = nr.room_id
     WHERE rr.user_id = ?
     ORDER BY rr.request_id DESC'
);
$roomReqs->execute([$userId]);
$roomReqRows = $roomReqs->fetchAll();

$pageTitle = 'Application & Request Status';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column gap-4">
    <!-- 1. Admission -->
    <div class="card shadow-xs">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-mortarboard me-2 text-primary"></i>Admission Applications</h6>
            <a href="<?= e(url('student/admission.php')) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Reference No</th><th>Course Details</th><th>Submission Date</th><th>Course Fee</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if ($admissionRows): foreach ($admissionRows as $a): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($a['application_no']) ?></td>
                            <td class="small"><?= e($a['course']) ?> (<?= e($a['study_mode']) ?>)</td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime($a['created_at']))) ?></td>
                            <td class="small fw-semibold"><?= e(formatMoney((float)$a['total_course_fee'])) ?></td>
                            <td><span class="badge <?= e(statusBadgeClass($a['status'])) ?>"><?= e($a['status']) ?></span></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="5" class="text-center text-muted small py-3">No admission application submitted.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. Hostel -->
    <div class="card shadow-xs">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-building me-2 text-teal"></i>Hostel Applications</h6>
            <a href="<?= e(url('student/hostel-application.php')) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Reference No</th><th>Preferred Type</th><th>Allocated Room</th><th>Hostel Fee</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if ($hostelRows): foreach ($hostelRows as $h): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($h['application_no']) ?></td>
                            <td class="small"><?= e($h['preferred_room_type']) ?></td>
                            <td class="small"><?= !empty($h['room_number']) ? e($h['room_number'] . ' — ' . $h['block_name']) : '<span class="text-muted">Not assigned yet</span>' ?></td>
                            <td class="small fw-semibold"><?= (float)$h['hostel_fee'] > 0 ? e(formatMoney((float)$h['hostel_fee'])) : '-' ?></td>
                            <td><span class="badge <?= e(statusBadgeClass($h['status'])) ?>"><?= e($h['status']) ?></span></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="5" class="text-center text-muted small py-3">No hostel application submitted.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. Fee Payments -->
    <div class="card shadow-xs">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-success"></i>Fee Payments</h6>
            <a href="<?= e(url('student/fee-payment.php')) ?>" class="btn btn-sm btn-outline-primary">Pay Fee</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Receipt No</th><th>Fee Type</th><th>Amount</th><th>Date</th><th>Method</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php if ($paymentRows): foreach ($paymentRows as $p): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($p['receipt_no']) ?></td>
                            <td class="small"><?= e($p['fee_type']) ?></td>
                            <td class="fw-semibold"><?= e(formatMoney((float)$p['amount'])) ?></td>
                            <td class="small text-muted"><?= e(date('d M Y', strtotime($p['payment_date']))) ?></td>
                            <td class="small"><?= e($p['payment_method']) ?></td>
                            <td><span class="badge <?= e(statusBadgeClass($p['status'])) ?>"><?= e($p['status']) ?></span></td>
                            <td class="text-end"><a href="<?= e(url('student/receipt.php?receipt_no=' . urlencode($p['receipt_no']))) ?>" class="btn btn-light btn-sm border">Receipt</a></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="7" class="text-center text-muted small py-3">No fee payments recorded.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 4. Leave Applications -->
    <div class="card shadow-xs">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-check me-2 text-warning-emphasis"></i>Leave Applications</h6>
            <a href="<?= e(url('student/leave-application.php')) ?>" class="btn btn-sm btn-outline-primary">Apply Leave</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Reference No</th><th>Leave Type</th><th>Period</th><th>Reason</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if ($leaveRows): foreach ($leaveRows as $l): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($l['leave_ref_no']) ?></td>
                            <td class="small"><?= e($l['leave_type']) ?></td>
                            <td class="small text-muted"><?= e($l['start_date']) ?> to <?= e($l['end_date']) ?></td>
                            <td class="small"><?= e($l['reason']) ?></td>
                            <td><span class="badge <?= e(statusBadgeClass($l['status'])) ?>"><?= e($l['status']) ?></span></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="5" class="text-center text-muted small py-3">No leave applications found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 5. Room Change Requests -->
    <div class="card shadow-xs">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-arrow-left-right me-2 text-info-emphasis"></i>Room Change Requests</h6>
            <a href="<?= e(url('student/room-request.php')) ?>" class="btn btn-sm btn-outline-primary">New Request</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Request Ref No</th><th>Current Room</th><th>Requested Room</th><th>Reason</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if ($roomReqRows): foreach ($roomReqRows as $r): ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($r['request_ref_no']) ?></td>
                            <td class="small"><?= e($r['curr_room'] . ' (' . $r['curr_block'] . ')') ?></td>
                            <td class="small"><?= !empty($r['req_room']) ? e($r['req_room'] . ' (' . $r['req_block'] . ')') : 'Any Available' ?></td>
                            <td class="small"><?= e($r['reason']) ?></td>
                            <td><span class="badge <?= e(statusBadgeClass($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="5" class="text-center text-muted small py-3">No room change requests submitted.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
