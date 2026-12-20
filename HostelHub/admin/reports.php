<?php
/**
 * Admin: Basic Summary Reports (Printable)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$admByStatus = $pdo->query("SELECT status, COUNT(*) AS cnt FROM admissions GROUP BY status")->fetchAll();
$roomsByBlock = $pdo->query(
    "SELECT block_name, COUNT(*) AS total_rooms, SUM(capacity) AS total_beds, SUM(occupied_beds) AS occ_beds
     FROM hostel_rooms GROUP BY block_name ORDER BY block_name ASC"
)->fetchAll();
$payByMethod = $pdo->query(
    "SELECT payment_method, COUNT(*) AS tx_count, SUM(amount) AS total_amt
     FROM fee_payments WHERE status = 'Success' GROUP BY payment_method"
)->fetchAll();
$leaveByStatus = $pdo->query("SELECT status, COUNT(*) AS cnt FROM leave_applications GROUP BY status")->fetchAll();

$pageTitle = 'System Reports';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h5 class="fw-bold mb-0">HostelHub Summary Reports</h5>
        <small class="text-muted">Live operational metrics across admissions, occupancy, fee collection, and leave.</small>
    </div>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
        <i class="bi bi-printer-fill me-1"></i> Print Report
    </button>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Admissions Overview</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Status</th><th class="text-end">Applications</th></tr></thead>
                    <tbody>
                        <?php if ($admByStatus): foreach ($admByStatus as $row): ?>
                        <tr>
                            <td><span class="badge <?= e(statusBadgeClass($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            <td class="text-end fw-bold"><?= (int)$row['cnt'] ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="2" class="text-center text-muted small py-3">No admission data.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Leave Requests Overview</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Status</th><th class="text-end">Requests</th></tr></thead>
                    <tbody>
                        <?php if ($leaveByStatus): foreach ($leaveByStatus as $row): ?>
                        <tr>
                            <td><span class="badge <?= e(statusBadgeClass($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            <td class="text-end fw-bold"><?= (int)$row['cnt'] ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="2" class="text-center text-muted small py-3">No leave data.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Hostel Occupancy by Block</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Block</th><th class="text-end">Rooms</th><th class="text-end">Occupied / Capacity</th></tr></thead>
                    <tbody>
                        <?php foreach ($roomsByBlock as $rb): ?>
                        <tr>
                            <td class="small fw-medium"><?= e($rb['block_name']) ?></td>
                            <td class="text-end small"><?= (int)$rb['total_rooms'] ?></td>
                            <td class="text-end small fw-bold"><?= (int)$rb['occ_beds'] ?> / <?= (int)$rb['total_beds'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Simulated Fee Collection by Method</h6></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Method</th><th class="text-end">Transactions</th><th class="text-end">Total Collected</th></tr></thead>
                    <tbody>
                        <?php if ($payByMethod): foreach ($payByMethod as $pm): ?>
                        <tr>
                            <td class="small fw-medium"><?= e($pm['payment_method']) ?></td>
                            <td class="text-end small"><?= (int)$pm['tx_count'] ?></td>
                            <td class="text-end small fw-bold text-success"><?= e(formatMoney((float)$pm['total_amt'])) ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="3" class="text-center text-muted small py-3">No payments collected yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
