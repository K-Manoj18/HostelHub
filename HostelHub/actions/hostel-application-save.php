<?php
/**
 * Action: Save Student Hostel Application
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/hostel-application.php');
}

verifyCsrfOrFail();

$preferredType = trim((string)($_POST['preferred_room_type'] ?? ''));
$validTypes = array_keys(getRoomTypeCatalog());

if (!in_array($preferredType, $validTypes, true)) {
    setFlash('danger', 'Please select a valid preferred room type.');
    redirect('student/hostel-application.php');
}

// Prevent duplicate active applications
$dup = $pdo->prepare("SELECT 1 FROM hostel_applications WHERE user_id = ? AND status IN ('Pending','Approved') LIMIT 1");
$dup->execute([$userId]);
if ($dup->fetchColumn()) {
    setFlash('warning', 'You already have a pending or approved hostel application.');
    redirect('student/hostel-application.php');
}

$appNo = generateReferenceNo('HST');

$stmt = $pdo->prepare(
    'INSERT INTO hostel_applications (user_id, application_no, preferred_room_type, application_date, status, hostel_fee)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$userId, $appNo, $preferredType, date('Y-m-d'), 'Pending', 0.00]);

setFlash('success', "Hostel application submitted! Reference No: {$appNo}");
redirect('student/hostel-application.php');
