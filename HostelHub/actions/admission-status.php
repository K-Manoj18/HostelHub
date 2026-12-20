<?php
/**
 * Action: Update Admission Application Status (Admin)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/admissions.php');
}

verifyCsrfOrFail();

$admId  = (int)($_POST['admission_id'] ?? 0);
$status = trim((string)($_POST['status'] ?? ''));

if ($admId <= 0 || !in_array($status, ['Approved', 'Rejected'], true)) {
    setFlash('danger', 'Invalid admission status update.');
    redirect('admin/admissions.php');
}

$stmt = $pdo->prepare("UPDATE admissions SET status = ? WHERE admission_id = ? AND status = 'Pending'");
$stmt->execute([$status, $admId]);

if ($stmt->rowCount() > 0) {
    setFlash('success', "Admission application marked as {$status}.");
} else {
    setFlash('warning', 'Admission application was already processed or not found.');
}

redirect('admin/admissions.php');
