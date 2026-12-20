<?php
/**
 * Admin: Students Directory & Profiles
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$search = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT u.user_id, u.name, u.email, u.created_at,
               sp.register_no, sp.mobile, sp.course, sp.address,
               (SELECT hr.room_number FROM hostel_applications ha
                INNER JOIN hostel_rooms hr ON ha.room_id = hr.room_id
                WHERE ha.user_id = u.user_id AND ha.status = 'Approved'
                ORDER BY ha.hostel_app_id DESC LIMIT 1) AS allocated_room
        FROM users u
        LEFT JOIN student_profiles sp ON u.user_id = sp.user_id
        WHERE u.role = 'student'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR sp.register_no LIKE ? OR sp.course LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY u.user_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$pageTitle = 'Students Directory';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i>Registered Students (<?= count($students) ?>)</h6>
        <form method="GET" class="d-flex gap-2">
            <input type="text" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Search name, reg no, course...">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?= e(url('admin/students.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Reg No</th>
                        <th>Student Name</th>
                        <th>Email &amp; Mobile</th>
                        <th>Course</th>
                        <th>Allocated Room</th>
                        <th>Pending Fee</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students): foreach ($students as $st): ?>
                    <?php $fees = getStudentFeeSummary($pdo, (int)$st['user_id']); ?>
                    <tr>
                        <td class="fw-semibold small"><?= e($st['register_no'] ?? 'N/A') ?></td>
                        <td class="small fw-medium"><?= e($st['name']) ?></td>
                        <td class="small">
                            <?= e($st['email']) ?><br>
                            <span class="text-muted"><?= e($st['mobile'] ?: '-') ?></span>
                        </td>
                        <td class="small"><?= e($st['course'] ?: 'Not enrolled') ?></td>
                        <td class="small">
                            <?= $st['allocated_room'] ? '<span class="badge bg-info-subtle text-info-emphasis">Room ' . e($st['allocated_room']) . '</span>' : '<span class="text-muted">None</span>' ?>
                        </td>
                        <td class="small fw-semibold <?= $fees['pending_fee'] > 0 ? 'text-danger' : 'text-success' ?>">
                            <?= e(formatMoney($fees['pending_fee'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="6" class="text-center text-muted small py-4">No students found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
