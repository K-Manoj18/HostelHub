<?php
/**
 * Action: Register Student Account
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}

verifyCsrfOrFail();

$name     = trim((string)($_POST['name'] ?? ''));
$email    = strtolower(trim((string)($_POST['email'] ?? '')));
$mobile   = trim((string)($_POST['mobile'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$confirm  = (string)($_POST['confirm_password'] ?? '');

if ($name === '' || strlen($name) < 2) {
    setFlash('danger', 'Please provide your full name.');
    redirect('register.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('danger', 'Please provide a valid email address.');
    redirect('register.php');
}

if (!isValidMobile($mobile)) {
    setFlash('danger', 'Please enter a valid 10-digit mobile number.');
    redirect('register.php');
}

if (strlen($password) < 6) {
    setFlash('danger', 'Password must be at least 6 characters long.');
    redirect('register.php');
}

if ($password !== $confirm) {
    setFlash('danger', 'Password and Confirm Password do not match.');
    redirect('register.php');
}

// Check duplicate email
$dupStmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
$dupStmt->execute([$email]);
if ($dupStmt->fetchColumn()) {
    setFlash('danger', 'An account with this email already exists. Please log in instead.');
    redirect('register.php');
}

try {
    $pdo->beginTransaction();

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $insertUser = $pdo->prepare(
        'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
    );
    $insertUser->execute([$name, $email, $hashedPassword, 'student']);
    $userId = (int)$pdo->lastInsertId();

    $regNo = generateRegisterNo($pdo);
    $insertProfile = $pdo->prepare(
        'INSERT INTO student_profiles (user_id, register_no, full_name, email, mobile) VALUES (?, ?, ?, ?, ?)'
    );
    $insertProfile->execute([$userId, $regNo, $name, $email, $mobile]);

    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['name']    = $name;
    $_SESSION['email']   = $email;
    $_SESSION['role']    = 'student';

    setFlash('success', "Account created successfully! Your Registration Number is {$regNo}.");
    redirect('student/dashboard.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Registration failed due to a server error. Please try again.');
    redirect('register.php');
}
