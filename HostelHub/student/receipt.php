<?php
/**
 * Printable Simulated Payment Receipt
 * Accessible by owning student or admin
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student', 'admin']);

$receiptNo = trim((string)($_GET['receipt_no'] ?? ''));
if ($receiptNo === '') {
    setFlash('danger', 'Missing receipt number.');
    redirect($user['role'] . '/dashboard.php');
}

$sql = 'SELECT fp.*, u.name AS user_name, u.email, sp.register_no, sp.course, sp.mobile
        FROM fee_payments fp
        INNER JOIN users u ON fp.user_id = u.user_id
        LEFT JOIN student_profiles sp ON fp.user_id = sp.user_id
        WHERE fp.receipt_no = ?';
$params = [$receiptNo];

if ($user['role'] === 'student') {
    $sql .= ' AND fp.user_id = ?';
    $params[] = $user['user_id'];
}
$sql .= ' LIMIT 1';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$receipt = $stmt->fetch();

if (!$receipt) {
    setFlash('danger', 'Receipt not found or you do not have permission to view it.');
    redirect($user['role'] === 'admin' ? 'admin/payments.php' : 'student/fee-payment.php');
}

$fees = getStudentFeeSummary($pdo, (int)$receipt['user_id']);

$pageTitle = 'Payment Receipt ' . $receipt['receipt_no'];
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= e(url($user['role'] === 'admin' ? 'admin/payments.php' : 'student/fee-payment.php')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Payments
    </a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
        <i class="bi bi-printer-fill me-1"></i> Print Receipt
    </button>
</div>

<div class="receipt-box p-4 p-md-5 shadow-xs">
    <div class="d-flex flex-wrap justify-content-between align-items-start border-bottom pb-4 mb-4 gap-3">
        <div class="d-flex align-items-center gap-3">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="HostelHub" width="48" height="48">
            <div>
                <h4 class="fw-bold mb-0 text-primary-navy">HostelHub</h4>
                <div class="small text-muted">College Hostel &amp; Student Services Management System</div>
            </div>
        </div>
        <div class="text-md-end">
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle mb-1">Simulated Academic Receipt</span>
            <h5 class="fw-bold mb-0"><?= e($receipt['receipt_no']) ?></h5>
            <small class="text-muted"><?= e(date('d M Y, h:i A', strtotime($receipt['payment_date']))) ?></small>
        </div>
    </div>

    <div class="row g-3 mb-4 small">
        <div class="col-sm-6">
            <div class="text-muted">Student Name</div>
            <div class="fw-bold fs-6"><?= e($receipt['user_name']) ?></div>
            <div class="text-muted">Reg No: <strong><?= e($receipt['register_no'] ?? 'N/A') ?></strong></div>
            <div class="text-muted">Email: <?= e($receipt['email']) ?></div>
        </div>
        <div class="col-sm-6 text-sm-end">
            <div class="text-muted">Course</div>
            <div class="fw-semibold"><?= e($receipt['course'] ?: 'Not Enrolled Yet') ?></div>
            <div class="text-muted mt-1">Payment Status</div>
            <span class="badge <?= e(statusBadgeClass($receipt['status'])) ?>"><?= e($receipt['status']) ?></span>
        </div>
    </div>

    <div class="table-responsive mb-4">
        <table class="table table-bordered mb-0">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Payment Method</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= e($receipt['fee_type']) ?> Fee Payment</td>
                    <td><?= e($receipt['payment_method']) ?> (Simulated)</td>
                    <td class="text-end fw-bold"><?= e(formatMoney((float)$receipt['amount'])) ?></td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2" class="text-end">Total Paid in This Transaction</th>
                    <th class="text-end text-success fs-5"><?= e(formatMoney((float)$receipt['amount'])) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="bg-light rounded-3 p-3 small d-flex flex-wrap justify-content-between gap-2">
        <span>Total Payable Fee: <strong><?= e(formatMoney($fees['total_fee'])) ?></strong></span>
        <span>Total Paid to Date: <strong class="text-success"><?= e(formatMoney($fees['paid_fee'])) ?></strong></span>
        <span>Remaining Balance: <strong class="text-danger"><?= e(formatMoney($fees['pending_fee'])) ?></strong></span>
    </div>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        This is a computer-generated simulated receipt for academic project demonstration. No signature is required.
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
