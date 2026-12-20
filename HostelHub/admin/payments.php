<?php
/**
 * Admin: Fee Payments & Transactions Log
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$payments = $pdo->query(
    'SELECT fp.*, u.name AS student_name, sp.register_no
     FROM fee_payments fp
     INNER JOIN users u ON fp.user_id = u.user_id
     LEFT JOIN student_profiles sp ON fp.user_id = sp.user_id
     ORDER BY fp.payment_id DESC'
)->fetchAll();

$totalSuccess = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE status = 'Success'")->fetchColumn();

$pageTitle = 'Fee Payments & Records';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-cash-stack me-2 text-success"></i>Simulated Fee Payment Records</h6>
        <span class="badge bg-success-subtle text-success border border-success-subtle fs-6">
            Total Collected: <?= e(formatMoney($totalSuccess)) ?>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Receipt No</th>
                        <th>Student</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th class="text-end">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($payments): foreach ($payments as $p): ?>
                    <tr>
                        <td class="fw-semibold small"><?= e($p['receipt_no']) ?></td>
                        <td class="small"><strong><?= e($p['student_name']) ?></strong><br><span class="text-muted"><?= e($p['register_no'] ?? '') ?></span></td>
                        <td class="small"><?= e($p['fee_type']) ?></td>
                        <td class="fw-semibold"><?= e(formatMoney((float)$p['amount'])) ?></td>
                        <td class="small text-muted"><?= e($p['payment_method']) ?></td>
                        <td class="small text-muted"><?= e(date('d M Y, h:i A', strtotime($p['payment_date']))) ?></td>
                        <td><span class="badge <?= e(statusBadgeClass($p['status'])) ?>"><?= e($p['status']) ?></span></td>
                        <td class="text-end">
                            <a href="<?= e(url('student/receipt.php?receipt_no=' . urlencode($p['receipt_no']))) ?>" class="btn btn-light btn-sm border">View</a>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="8" class="text-center text-muted small py-4">No fee payments recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
