<?php
/**
 * Action: Save Student Leave Application
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/leave-application.php');
}

verifyCsrfOrFail();

$profStmt = $pdo->prepare('SELECT register_no FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$registerNo = (string)($profStmt->fetchColumn() ?: '');

$leaveType = trim((string)($_POST['leave_type'] ?? ''));
$startDate = trim((string)($_POST['start_date'] ?? ''));
$endDate   = trim((string)($_POST['end_date'] ?? ''));
$reason    = trim((string)($_POST['reason'] ?? ''));

$validTypes = ['Home Visit', 'Medical Leave', 'Academic / Event', 'Personal Emergency'];

if ($registerNo === '' || !in_array($leaveType, $validTypes, true) || $startDate === '' || $endDate === '' || $reason === '') {
    setFlash('danger', 'Please fill out all required leave application fields.');
    redirect('student/leave-application.php');
}

if ($endDate < $startDate) {
    setFlash('danger', 'Leave end date cannot be earlier than start date.');
    redirect('student/leave-application.php');
}

$refNo = generateReferenceNo('LVE');

$stmt = $pdo->prepare(
    'INSERT INTO leave_applications (user_id, leave_ref_no, register_no, leave_type, start_date, end_date, reason, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$userId, $refNo, $registerNo, $leaveType, $startDate, $endDate, $reason, 'Pending']);

setFlash('success', "Leave application submitted! Reference No: {$refNo}");
redirect('student/leave-application.php');
