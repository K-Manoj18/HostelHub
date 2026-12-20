<?php
/**
 * Admin: Manage Admission Applications
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$admissions = $pdo->query(
    'SELECT a.*, u.name AS student_name, u.email, sp.register_no
     FROM admissions a
     INNER JOIN users u ON a.user_id = u.user_id
     LEFT JOIN student_profiles sp ON a.user_id = sp.user_id
     ORDER BY FIELD(a.status, "Pending", "Approved", "Rejected"), a.admission_id DESC'
)->fetchAll();

$pageTitle = 'Admission Applications';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-check-fill me-2 text-primary"></i>Student Admission Applications</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>App No</th>
                        <th>Student</th>
                        <th>Qualifying Exam</th>
                        <th>Course &amp; Mode</th>
                        <th>Course Fee</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($admissions): foreach ($admissions as $a): ?>
                    <tr>
                        <td class="fw-semibold small"><?= e($a['application_no']) ?></td>
                        <td class="small">
                            <strong><?= e($a['student_name']) ?></strong><br>
                            <span class="text-muted"><?= e($a['register_no'] ?? '') ?> &bull; <?= e($a['mobile']) ?></span>
                        </td>
                        <td class="small"><?= e($a['qualifying_exam']) ?><br><span class="text-muted">Score: <?= e($a['percentage_cgpa']) ?></span></td>
                        <td class="small"><?= e($a['course']) ?><br><span class="text-muted"><?= e($a['study_mode']) ?></span></td>
                        <td class="small fw-semibold"><?= e(formatMoney((float)$a['total_course_fee'])) ?></td>
                        <td><span class="badge <?= e(statusBadgeClass($a['status'])) ?>"><?= e($a['status']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($a['status'] === 'Pending'): ?>
                                <form action="<?= e(url('actions/admission-status.php')) ?>" method="POST" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="admission_id" value="<?= (int)$a['admission_id'] ?>">
                                    <input type="hidden" name="status" value="Approved">
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>
                                <form action="<?= e(url('actions/admission-status.php')) ?>" method="POST" class="d-inline" data-confirm-submit="Reject this admission application?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="admission_id" value="<?= (int)$a['admission_id'] ?>">
                                    <input type="hidden" name="status" value="Rejected">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">Processed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="7" class="text-center text-muted small py-4">No admission applications submitted yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
