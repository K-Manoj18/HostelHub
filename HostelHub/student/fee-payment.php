<?php
/**
 * Student Simulated Fee Payment Page
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$fees = getStudentFeeSummary($pdo, $userId);

$payStmt = $pdo->prepare('SELECT * FROM fee_payments WHERE user_id = ? ORDER BY payment_id DESC');
$payStmt->execute([$userId]);
$payments = $payStmt->fetchAll();

$pageTitle = 'Fee Payment (Simulated)';
include __DIR__ . '/../includes/header.php';
?>

<div class="alert alert-accent shadow-xs mb-4">
    <i class="bi bi-shield-exclamation me-2 text-accent"></i>
    <strong>Academic Demonstration Notice:</strong> Payments on HostelHub are simulated for academic demonstration. No real payment gateway or actual financial transaction is involved.
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-xs mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-calculator me-2 text-primary"></i>Fee Breakdown</h6>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush small">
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
                        <strong><?= e(formatMoney($fees['total_fee'])) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between text-success">
                        <span>Previously Paid Amount</span>
                        <strong><?= e(formatMoney($fees['paid_fee'])) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between border-bottom-0">
                        <span class="fw-bold text-danger">Pending Amount</span>
                        <strong class="fs-5 text-danger"><?= e(formatMoney($fees['pending_fee'])) ?></strong>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-credit-card-2-front me-2 text-teal"></i>Make Simulated Payment</h6>
            </div>
            <div class="card-body">
                <?php if ($fees['total_fee'] <= 0): ?>
                    <div class="alert alert-light border text-muted small mb-0">
                        No fee charges are currently billed. Submit your <a href="<?= e(url('student/admission.php')) ?>">Admission Form</a> or wait for Hostel Room Allocation.
                    </div>
                <?php elseif ($fees['pending_fee'] <= 0): ?>
                    <div class="alert alert-success border-0 mb-0 small">
                        <i class="bi bi-check-circle-fill me-1"></i> All billed course and hostel fees are fully paid!
                    </div>
                <?php else: ?>
                    <form action="<?= e(url('actions/payment-save.php')) ?>" method="POST" class="js-validate-form" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="feeType" class="form-label fw-medium">Fee Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="feeType" name="fee_type" required>
                                <option value="Course">Course Fee</option>
                                <option value="Hostel">Hostel Fee</option>
                                <option value="Combined">Combined (Course + Hostel)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="paymentAmount" class="form-label fw-medium mb-0">Payment Amount (₹) <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="payFullPendingBtn">Pay Full Pending</button>
                            </div>
                            <input type="number" step="0.01" min="1" max="<?= e((string)$fees['pending_fee']) ?>"
                                   data-max-pending="<?= e((string)$fees['pending_fee']) ?>"
                                   class="form-control" id="paymentAmount" name="amount"
                                   placeholder="Max <?= e(number_format($fees['pending_fee'], 2, '.', '')) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="paymentMethod" class="form-label fw-medium">Payment Method <span class="text-danger">*</span></label>
                            <select class="form-select" id="paymentMethod" name="payment_method" required>
                                <option value="">Select Method...</option>
                                <option value="UPI">UPI (Simulated)</option>
                                <option value="Debit Card">Debit Card (Simulated)</option>
                                <option value="Credit Card">Credit Card (Simulated)</option>
                                <option value="Net Banking">Net Banking (Simulated)</option>
                            </select>
                        </div>

                        <div class="bg-light rounded-3 p-3 mb-3 d-flex justify-content-between align-items-center small">
                            <span class="text-muted">Remaining Balance After Payment:</span>
                            <strong class="text-dark" id="remainingAfterPay"><?= e(formatMoney($fees['pending_fee'])) ?></strong>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-lock-fill me-1"></i> Complete Simulated Payment
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Payment History &amp; Receipts</h6>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($payments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Receipt No</th>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($p['receipt_no']) ?></td>
                                <td class="small"><?= e($p['fee_type']) ?></td>
                                <td class="fw-semibold"><?= e(formatMoney((float)$p['amount'])) ?></td>
                                <td class="small text-muted"><?= e($p['payment_method']) ?></td>
                                <td class="small text-muted"><?= e(date('d M Y', strtotime($p['payment_date']))) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($p['status'])) ?>"><?= e($p['status']) ?></span></td>
                                <td>
                                    <a href="<?= e(url('student/receipt.php?receipt_no=' . urlencode($p['receipt_no']))) ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-receipt"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-4 text-center text-muted small">No payment records found yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
