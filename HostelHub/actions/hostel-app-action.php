<?php
/**
 * Action: Reject or Approve Hostel Application Status (Warden/Admin)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('warden/hostel-applications.php');
}

verifyCsrfOrFail();

$appId = (int)($_POST['hostel_app_id'] ?? 0);
$action = trim((string)($_POST['action'] ?? ''));

if ($appId <= 0 || !in_array($action, ['reject'], true)) {
    setFlash('danger', 'Invalid application action.');
    redirect('warden/hostel-applications.php');
}

$stmt = $pdo->prepare('SELECT status, room_id FROM hostel_applications WHERE hostel_app_id = ? LIMIT 1');
$stmt->execute([$appId]);
$app = $stmt->fetch();

if (!$app || $app['status'] !== 'Pending') {
    setFlash('warning', 'Only pending applications can be rejected here.');
    redirect('warden/hostel-applications.php');
}

$upd = $pdo->prepare("UPDATE hostel_applications SET status = 'Rejected' WHERE hostel_app_id = ?");
$upd->execute([$appId]);

setFlash('success', 'Hostel application marked as Rejected.');
redirect('warden/hostel-applications.php');
