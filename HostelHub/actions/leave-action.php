<?php
/**
 * Action: Approve or Reject Leave Application
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('warden/leave-requests.php');
}

verifyCsrfOrFail();

$leaveId = (int)($_POST['leave_id'] ?? 0);
$status  = trim((string)($_POST['status'] ?? ''));

if ($leaveId <= 0 || !in_array($status, ['Approved', 'Rejected'], true)) {
    setFlash('danger', 'Invalid leave request action.');
    redirect('warden/leave-requests.php');
}

$stmt = $pdo->prepare("UPDATE leave_applications SET status = ? WHERE leave_id = ? AND status = 'Pending'");
$stmt->execute([$status, $leaveId]);

if ($stmt->rowCount() > 0) {
    setFlash('success', "Leave application marked as {$status}.");
} else {
    setFlash('warning', 'Leave application was already reviewed or not found.');
}

redirect('warden/leave-requests.php');
