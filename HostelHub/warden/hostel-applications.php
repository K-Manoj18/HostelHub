<?php
/**
 * Warden: View & Review Hostel Applications
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

$statusFilter = trim((string)($_GET['status'] ?? ''));
$sql = 'SELECT ha.*, u.name AS student_name, u.email, sp.register_no, sp.course,
               hr.room_number, hr.block_name
        FROM hostel_applications ha
        INNER JOIN users u ON ha.user_id = u.user_id
        LEFT JOIN student_profiles sp ON ha.user_id = sp.user_id
        LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id';
$params = [];
if (in_array($statusFilter, ['Pending', 'Approved', 'Rejected'], true)) {
    $sql .= ' WHERE ha.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY ha.hostel_app_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

$pageTitle = 'Hostel Applications';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-journal-check me-2 text-primary"></i>Student Hostel Applications</h6>
        <div class="btn-group btn-group-sm">
            <a href="<?= e(url('warden/hostel-applications.php')) ?>" class="btn <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">All</a>
            <a href="<?= e(url('warden/hostel-applications.php?status=Pending')) ?>" class="btn <?= $statusFilter === 'Pending' ? 'btn-primary' : 'btn-outline-secondary' ?>">Pending</a>
            <a href="<?= e(url('warden/hostel-applications.php?status=Approved')) ?>" class="btn <?= $statusFilter === 'Approved' ? 'btn-primary' : 'btn-outline-secondary' ?>">Approved</a>
            <a href="<?= e(url('warden/hostel-applications.php?status=Rejected')) ?>" class="btn <?= $statusFilter === 'Rejected' ? 'btn-primary' : 'btn-outline-secondary' ?>">Rejected</a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Ref No</th>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Pref. Type</th>
                        <th>Applied On</th>
                        <th>Allocated Room</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($applications): foreach ($applications as $app): ?>
                    <tr>
                        <td class="fw-semibold small"><?= e($app['application_no']) ?></td>
                        <td class="small">
                            <strong><?= e($app['student_name']) ?></strong><br>
                            <span class="text-muted"><?= e($app['register_no'] ?? '') ?></span>
                        </td>
                        <td class="small"><?= e($app['course'] ?: 'N/A') ?></td>
                        <td class="small"><?= e($app['preferred_room_type']) ?></td>
                        <td class="small text-muted"><?= e($app['application_date']) ?></td>
                        <td class="small">
                            <?= !empty($app['room_number']) ? e($app['room_number'] . ' (' . $app['block_name'] . ')') : '<span class="text-muted">Not Allocated</span>' ?>
                        </td>
                        <td><span class="badge <?= e(statusBadgeClass($app['status'])) ?>"><?= e($app['status']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($app['status'] === 'Pending'): ?>
                                <a href="<?= e(url('warden/room-allocation.php?app_id=' . (int)$app['hostel_app_id'])) ?>" class="btn btn-success btn-sm">
                                    <i class="bi bi-door-open me-1"></i>Allocate
                                </a>
                                <form action="<?= e(url('actions/hostel-app-action.php')) ?>" method="POST" class="d-inline" data-confirm-submit="Reject this hostel application?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="hostel_app_id" value="<?= (int)$app['hostel_app_id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                </form>
                            <?php elseif ($app['status'] === 'Approved' && empty($app['room_id'])): ?>
                                <a href="<?= e(url('warden/room-allocation.php?app_id=' . (int)$app['hostel_app_id'])) ?>" class="btn btn-primary btn-sm">Assign Room</a>
                            <?php else: ?>
                                <span class="text-muted small">Reviewed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="8" class="text-center text-muted small py-4">No hostel applications found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
