<?php
/**
 * Action: Save Student Admission Application
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student/admission.php');
}

verifyCsrfOrFail();

// Prevent duplicate Pending/Approved admission
$existStmt = $pdo->prepare("SELECT status FROM admissions WHERE user_id = ? AND status IN ('Pending','Approved') LIMIT 1");
$existStmt->execute([$userId]);
if ($existStmt->fetch()) {
    setFlash('warning', 'You already have an active admission application on file.');
    redirect('student/admission.php');
}

$studentName = trim((string)($_POST['student_name'] ?? ''));
$dob         = trim((string)($_POST['dob'] ?? ''));
$gender      = trim((string)($_POST['gender'] ?? ''));
$email       = trim((string)($_POST['email'] ?? ''));
$mobile      = trim((string)($_POST['mobile'] ?? ''));
$address     = trim((string)($_POST['address'] ?? ''));
$exam        = trim((string)($_POST['qualifying_exam'] ?? ''));
$scoreRaw    = trim((string)($_POST['percentage_cgpa'] ?? ''));
$course      = trim((string)($_POST['course'] ?? ''));
$studyMode   = trim((string)($_POST['study_mode'] ?? ''));

$courses = getCourseCatalog();

if ($studentName === '' || $dob === '' || !in_array($gender, ['Male', 'Female', 'Other'], true)
    || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isValidMobile($mobile)
    || $address === '' || $exam === '' || !is_numeric($scoreRaw)
    || !array_key_exists($course, $courses) || !in_array($studyMode, ['Full-Time', 'Part-Time'], true)) {
    setFlash('danger', 'Please complete all admission fields with valid information.');
    redirect('student/admission.php');
}

$score = (float)$scoreRaw;
if ($score <= 0 || $score > 100) {
    setFlash('danger', 'Percentage/CGPA must be between 0.1 and 100.');
    redirect('student/admission.php');
}

$courseFee = (float)$courses[$course];
$appNo = generateReferenceNo('ADM');

try {
    $pdo->beginTransaction();

    $ins = $pdo->prepare(
        'INSERT INTO admissions (user_id, application_no, dob, gender, mobile, address, qualifying_exam, percentage_cgpa, course, study_mode, total_course_fee, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $userId, $appNo, $dob, $gender, $mobile, $address,
        $exam, $score, $course, $studyMode, $courseFee, 'Pending'
    ]);

    // Sync profile fields
    $updProf = $pdo->prepare(
        'UPDATE student_profiles
         SET full_name = ?, mobile = ?, address = ?, course = ?, academic_details = ?
         WHERE user_id = ?'
    );
    $updProf->execute([
        $studentName,
        $mobile,
        $address,
        $course,
        "{$exam} - {$score} | {$studyMode}",
        $userId
    ]);

    $pdo->commit();
    setFlash('success', "Admission application submitted successfully! Reference No: {$appNo}");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Could not save admission application. Please try again.');
}

redirect('student/admission.php');
