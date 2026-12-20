<?php
/**
 * Student Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

// Profile
$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$profile = $profStmt->fetch();

// Latest Admission
$admStmt = $pdo->prepare('SELECT * FROM admissions WHERE user_id = ? ORDER BY admission_id DESC LIMIT 1');
$admStmt->execute([$userId]);
$admission = $admStmt->fetch();

// Latest Hostel Application + Room Info
$haStmt = $pdo->prepare(
    'SELECT ha.*, hr.room_number, hr.block_name, hr.room_type
     FROM hostel_applications ha
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     WHERE ha.user_id = ?
     ORDER BY ha.hostel_app_id DESC LIMIT 1'
);
$haStmt->execute([$userId]);
$hostelApp = $haStmt->fetch();

// Fee Summary
$fees = getStudentFeeSummary($pdo, $userId);

// Latest Leave
$leaveStmt = $pdo->prepare('SELECT * FROM leave_applications WHERE user_id = ? ORDER BY leave_id DESC LIMIT 1');
$leaveStmt->execute([$userId]);
$latestLeave = $leaveStmt->fetch();

// Recent Payments
$payStmt = $pdo->prepare('SELECT * FROM fee_payments WHERE user_id = ? ORDER BY payment_id DESC LIMIT 5');
$payStmt->execute([$userId]);
$recentPayments = $payStmt->fetchAll();

$pageTitle = 'Student Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs mb-4" style="border-left: 4px solid var(--hh-orange);">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4 class="fw-bold mb-1">Welcome, <?= e($profile['full_name'] ?? $user['name']) ?></h4>
            <div class="text-muted small d-flex flex-wrap gap-3">
                <span>Registration No: <strong class="text-dark"><?= e($profile['register_no'] ?? 'Pending') ?></strong></span>
                <?php if (!empty($profile['course'])): ?>
                    <span>Course: <strong class="text-dark"><?= e($profile['course']) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('student/admission.php')) ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-text me-1"></i>Admission form
            </a>
            <a href="<?= e(url('student/fee-payment.php')) ?>" class="btn btn-accent btn-sm">
                <i class="bi bi-credit-card me-1"></i>Pay fees
            </a>
        </div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Admission status</span>
                    <span class="kpi-icon bg-light text-dark border"><i class="bi bi-mortarboard-fill"></i></span>
                </div>
                <?php $admStatus = $admission['status'] ?? 'Not Submitted'; ?>
                <h5 class="fw-bold mb-1">
                    <span class="badge <?= e(statusBadgeClass($admStatus)) ?>"><?= e($admStatus) ?></span>
                </h5>
                <div class="small text-muted">
                    <?= $admission ? 'Ref: ' . e($admission['application_no']) : '<a href="' . e(url('student/admission.php')) . '">Submit Admission</a>' ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Hostel and room</span>
                    <span class="kpi-icon bg-light text-dark border"><i class="bi bi-door-open-fill"></i></span>
                </div>
                <?php $haStatus = $hostelApp['status'] ?? 'Not Applied'; ?>
                <h5 class="fw-bold mb-1">
                    <?php if (!empty($hostelApp['room_number'])): ?>
                        Room <?= e($hostelApp['room_number']) ?>
                    <?php else: ?>
                        <span class="badge <?= e(statusBadgeClass($haStatus)) ?>"><?= e($haStatus) ?></span>
                    <?php endif; ?>
                </h5>
                <div class="small text-muted">
                    <?php if (!empty($hostelApp['room_number'])): ?>
                        <?= e($hostelApp['block_name']) ?> (<?= e($hostelApp['room_type']) ?>)
                    <?php elseif ($hostelApp): ?>
                        Ref: <?= e($hostelApp['application_no']) ?> (<?= e($hostelApp['preferred_room_type']) ?>)
                    <?php else: ?>
                        <a href="<?= e(url('student/hostel-application.php')) ?>">Apply for Hostel</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Pending Fee</span>
                    <span class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-wallet2"></i></span>
                </div>
                <h4 class="fw-bold mb-1 <?= $fees['pending_fee'] > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= e(formatMoney($fees['pending_fee'])) ?>
                </h4>
                <div class="small text-muted">
                    Total: <?= e(formatMoney($fees['total_fee'])) ?> &bull; Paid: <?= e(formatMoney($fees['paid_fee'])) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Latest Leave Request</span>
                    <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-calendar2-check-fill"></i></span>
                </div>
                <?php $lvStatus = $latestLeave['status'] ?? 'No Requests'; ?>
                <h5 class="fw-bold mb-1">
                    <span class="badge <?= e(statusBadgeClass($lvStatus)) ?>"><?= e($lvStatus) ?></span>
                </h5>
                <div class="small text-muted">
                    <?= $latestLeave ? e($latestLeave['leave_type']) . ' (' . e($latestLeave['start_date']) . ')' : '<a href="' . e(url('student/leave-application.php')) . '">Apply for Leave</a>' ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Fee & Recent Activity -->
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2 text-primary"></i>Fee Summary</h6>
                <a href="<?= e(url('student/fee-payment.php')) ?>" class="btn btn-sm btn-outline-primary">Pay Now</a>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Course Fee</span>
                        <strong><?= e(formatMoney($fees['course_fee'])) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Approved Hostel Fee</span>
                        <strong><?= e(formatMoney($fees['hostel_fee'])) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="fw-semibold">Total Payable Fee</span>
                        <strong class="text-dark"><?= e(formatMoney($fees['total_fee'])) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-success">Paid Fee (Simulated)</span>
                        <strong class="text-success"><?= e(formatMoney($fees['paid_fee'])) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between border-bottom-0">
                        <span class="fw-bold text-danger">Pending Balance</span>
                        <strong class="fs-5 text-danger"><?= e(formatMoney($fees['pending_fee'])) ?></strong>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-teal"></i>Recent Fee Payments</h6>
                <a href="<?= e(url('student/application-status.php')) ?>" class="small text-decoration-none">View All Records</a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentPayments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Receipt No</th>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPayments as $p): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($p['receipt_no']) ?></td>
                                <td class="small"><?= e($p['fee_type']) ?></td>
                                <td class="fw-semibold"><?= e(formatMoney((float)$p['amount'])) ?></td>
                                <td class="small text-muted"><?= e($p['payment_method']) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($p['status'])) ?>"><?= e($p['status']) ?></span></td>
                                <td class="text-end">
                                    <a href="<?= e(url('student/receipt.php?receipt_no=' . urlencode($p['receipt_no']))) ?>" class="btn btn-light btn-sm border">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-4 text-center text-muted small">No payment transactions recorded yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
