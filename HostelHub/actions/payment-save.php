<?php
/**
 * Action: Process Simulated Fee Payment
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/fee-payment.php');
}

verifyCsrfOrFail();

$feeType = trim((string)($_POST['fee_type'] ?? ''));
$amountRaw = trim((string)($_POST['amount'] ?? ''));
$method = trim((string)($_POST['payment_method'] ?? ''));

$validTypes = ['Course', 'Hostel', 'Combined'];
$validMethods = ['UPI', 'Debit Card', 'Credit Card', 'Net Banking'];

if (!in_array($feeType, $validTypes, true) || !in_array($method, $validMethods, true) || !is_numeric($amountRaw)) {
    setFlash('danger', 'Please provide valid fee type, amount, and payment method.');
    redirect('student/fee-payment.php');
}

$amount = round((float)$amountRaw, 2);
$fees = getStudentFeeSummary($pdo, $userId);
$pending = $fees['pending_fee'];

if ($amount <= 0) {
    setFlash('danger', 'Payment amount must be greater than zero.');
    redirect('student/fee-payment.php');
}

if ($pending <= 0 || $amount > $pending + 0.001) {
    setFlash('danger', 'Invalid or excessive payment amount. Pending balance is ' . formatMoney($pending) . '.');
    redirect('student/fee-payment.php');
}

$receiptNo = generateReferenceNo('RCP');

$stmt = $pdo->prepare(
    'INSERT INTO fee_payments (user_id, receipt_no, fee_type, amount, payment_method, status)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$userId, $receiptNo, $feeType, $amount, $method, 'Success']);

setFlash('success', "Simulated payment successful! Receipt No: {$receiptNo}");
redirect('student/receipt.php?receipt_no=' . urlencode($receiptNo));
