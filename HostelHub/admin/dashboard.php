<?php
/**
 * Administrator Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['admin']);

$totalStudents   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalHostelApps = (int)$pdo->query('SELECT COUNT(*) FROM hostel_applications')->fetchColumn();
$approvedApps    = (int)$pdo->query("SELECT COUNT(*) FROM hostel_applications WHERE status = 'Approved'")->fetchColumn();
$pendingApps     = (int)$pdo->query("SELECT COUNT(*) FROM hostel_applications WHERE status = 'Pending'")->fetchColumn();
$totalRooms      = (int)$pdo->query('SELECT COUNT(*) FROM hostel_rooms')->fetchColumn();
$availRooms      = (int)$pdo->query("SELECT COUNT(*) FROM hostel_rooms WHERE status = 'Available' AND occupied_beds < capacity")->fetchColumn();
$occRooms        = (int)$pdo->query("SELECT COUNT(*) FROM hostel_rooms WHERE occupied_beds > 0")->fetchColumn();
$totalCollected  = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE status = 'Success'")->fetchColumn();
$pendingAdm      = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Pending'")->fetchColumn();
$pendingLeaves   = (int)$pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status = 'Pending'")->fetchColumn();

$recentPayments = $pdo->query(
    'SELECT fp.*, u.name AS student_name
     FROM fee_payments fp
     INNER JOIN users u ON fp.user_id = u.user_id
     ORDER BY fp.payment_id DESC LIMIT 5'
)->fetchAll();

$recentAdmissions = $pdo->query(
    'SELECT a.*, u.name AS student_name
     FROM admissions a
     INNER JOIN users u ON a.user_id = u.user_id
     ORDER BY a.admission_id DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Administrator Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Total students</span>
                    <span class="kpi-icon bg-light text-dark border"><i class="bi bi-people-fill"></i></span>
                </div>
                <h3 class="fw-bold mb-1"><?= $totalStudents ?></h3>
                <a href="<?= e(url('admin/students.php')) ?>" class="small text-decoration-none">Manage students</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Hostel applications</span>
                    <span class="kpi-icon bg-light text-dark border"><i class="bi bi-journal-text"></i></span>
                </div>
                <h3 class="fw-bold mb-1"><?= $totalHostelApps ?></h3>
                <span class="small text-muted"><?= $approvedApps ?> approved, <?= $pendingApps ?> pending</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Hostel rooms</span>
                    <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-building-fill"></i></span>
                </div>
                <h3 class="fw-bold mb-1"><?= $totalRooms ?></h3>
                <span class="small text-muted"><?= $availRooms ?> available, <?= $occRooms ?> occupied</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Total fee collected</span>
                    <span class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-currency-rupee"></i></span>
                </div>
                <h4 class="fw-bold mb-1 text-success"><?= e(formatMoney($totalCollected)) ?></h4>
                <span class="small text-muted"><?= $pendingAdm ?> pending admissions, <?= $pendingLeaves ?> pending leave</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Recent Admissions</h6>
                <a href="<?= e(url('admin/admissions.php')) ?>" class="btn btn-sm btn-outline-primary">Review All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>App No</th><th>Student</th><th>Course</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if ($recentAdmissions): foreach ($recentAdmissions as $a): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($a['application_no']) ?></td>
                                <td class="small"><?= e($a['student_name']) ?></td>
                                <td class="small"><?= e($a['course']) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($a['status'])) ?>"><?= e($a['status']) ?></span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="4" class="text-center text-muted small py-3">No admission records yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Recent Simulated Payments</h6>
                <a href="<?= e(url('admin/payments.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Receipt No</th><th>Student</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if ($recentPayments): foreach ($recentPayments as $p): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($p['receipt_no']) ?></td>
                                <td class="small"><?= e($p['student_name']) ?></td>
                                <td class="small fw-semibold"><?= e(formatMoney((float)$p['amount'])) ?></td>
                                <td class="small text-muted"><?= e($p['payment_method']) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($p['status'])) ?>"><?= e($p['status']) ?></span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center text-muted small py-3">No payment records yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
