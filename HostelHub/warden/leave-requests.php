<?php
/**
 * Warden: Leave Requests Management
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

$leaves = $pdo->query(
    'SELECT la.*, u.name AS student_name
     FROM leave_applications la
     INNER JOIN users u ON la.user_id = u.user_id
     ORDER BY FIELD(la.status, "Pending", "Approved", "Rejected"), la.leave_id DESC'
)->fetchAll();

$pageTitle = 'Student Leave Requests';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-calendar-event-fill me-2 text-primary"></i>Leave Applications Review</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Ref No</th>
                        <th>Student</th>
                        <th>Reg No</th>
                        <th>Leave Type</th>
                        <th>Dates</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-end">Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($leaves): foreach ($leaves as $lv): ?>
                    <tr>
                        <td class="fw-semibold small"><?= e($lv['leave_ref_no']) ?></td>
                        <td class="small fw-medium"><?= e($lv['student_name']) ?></td>
                        <td class="small text-muted"><?= e($lv['register_no']) ?></td>
                        <td class="small"><?= e($lv['leave_type']) ?></td>
                        <td class="small text-muted"><?= e($lv['start_date']) ?> to <?= e($lv['end_date']) ?></td>
                        <td class="small"><?= e($lv['reason']) ?></td>
                        <td><span class="badge <?= e(statusBadgeClass($lv['status'])) ?>"><?= e($lv['status']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($lv['status'] === 'Pending'): ?>
                                <form action="<?= e(url('actions/leave-action.php')) ?>" method="POST" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="leave_id" value="<?= (int)$lv['leave_id'] ?>">
                                    <input type="hidden" name="status" value="Approved">
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>
                                <form action="<?= e(url('actions/leave-action.php')) ?>" method="POST" class="d-inline" data-confirm-submit="Reject this leave request?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="leave_id" value="<?= (int)$lv['leave_id'] ?>">
                                    <input type="hidden" name="status" value="Rejected">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">Reviewed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="8" class="text-center text-muted small py-4">No leave applications found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
