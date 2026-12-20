<?php
/**
 * Action: Update Student Profile (Own Profile Only)
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/profile.php');
}

verifyCsrfOrFail();

$fullName = trim((string)($_POST['full_name'] ?? ''));
$mobile   = trim((string)($_POST['mobile'] ?? ''));
$address  = trim((string)($_POST['address'] ?? ''));
$academic = trim((string)($_POST['academic_details'] ?? ''));

if ($fullName === '' || !isValidMobile($mobile) || $address === '') {
    $msg = 'Please enter valid full name, 10-digit mobile number, and address.';
    if (isAjaxRequest()) {
        jsonResponse(false, $msg, [], 422);
    }
    setFlash('danger', $msg);
    redirect('student/profile.php');
}

try {
    $pdo->beginTransaction();

    $updProf = $pdo->prepare(
        'UPDATE student_profiles SET full_name = ?, mobile = ?, address = ?, academic_details = ? WHERE user_id = ?'
    );
    $updProf->execute([$fullName, $mobile, $address, $academic, $userId]);

    $updUser = $pdo->prepare('UPDATE users SET name = ? WHERE user_id = ?');
    $updUser->execute([$fullName, $userId]);
    $_SESSION['name'] = $fullName;

    $pdo->commit();

    if (isAjaxRequest()) {
        jsonResponse(true, 'Your profile details have been updated.');
    }
    setFlash('success', 'Profile updated successfully.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isAjaxRequest()) {
        jsonResponse(false, 'Unable to update profile right now.', [], 500);
    }
    setFlash('danger', 'Unable to update profile right now.');
}

redirect('student/profile.php');
