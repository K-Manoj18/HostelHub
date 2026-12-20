<?php
/**
 * Student Leave Application Page & History
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$profStmt = $pdo->prepare('SELECT register_no, full_name FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$profile = $profStmt->fetch();

$leaveStmt = $pdo->prepare('SELECT * FROM leave_applications WHERE user_id = ? ORDER BY leave_id DESC');
$leaveStmt->execute([$userId]);
$leaves = $leaveStmt->fetchAll();

$pageTitle = 'Leave Application';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-plus me-2 text-primary"></i>Submit Leave Request</h6>
            </div>
            <div class="card-body p-4">
                <form action="<?= e(url('actions/leave-save.php')) ?>" method="POST" class="js-validate-form" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="leaveRegNo" class="form-label fw-medium">Student / Register Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control bg-light" id="leaveRegNo" name="register_no"
                               value="<?= e($profile['register_no'] ?? '') ?>" readonly required>
                    </div>

                    <div class="mb-3">
                        <label for="leaveType" class="form-label fw-medium">Leave Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="leaveType" name="leave_type" required>
                            <option value="">Select Leave Type...</option>
                            <option value="Home Visit">Home Visit</option>
                            <option value="Medical Leave">Medical Leave</option>
                            <option value="Academic / Event">Academic / Event</option>
                            <option value="Personal Emergency">Personal Emergency</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="leaveStartDate" class="form-label fw-medium">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="leaveStartDate" name="start_date" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="leaveEndDate" class="form-label fw-medium">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="leaveEndDate" name="end_date" min="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="leaveReason" class="form-label fw-medium">Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="leaveReason" name="reason" rows="3" placeholder="Provide clear details for your leave request..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-send me-1"></i> Submit Leave Application
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-teal"></i>My Leave History</h6>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($leaves)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Ref No</th>
                                <th>Type</th>
                                <th>Dates</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leaves as $lv): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($lv['leave_ref_no']) ?></td>
                                <td class="small"><?= e($lv['leave_type']) ?></td>
                                <td class="small text-muted"><?= e($lv['start_date']) ?> to <?= e($lv['end_date']) ?></td>
                                <td class="small"><?= e($lv['reason']) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($lv['status'])) ?>"><?= e($lv['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-4 text-center text-muted small">No leave applications submitted yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
