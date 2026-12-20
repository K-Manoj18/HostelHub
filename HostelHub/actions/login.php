<?php
/**
 * Action: Authenticate User (Student / Warden / Admin)
 */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

verifyCsrfOrFail();

$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    setFlash('danger', 'Please enter a valid email address and password.');
    redirect('login.php');
}

$stmt = $pdo->prepare('SELECT user_id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    setFlash('danger', 'Invalid email or password. Please check your credentials and try again.');
    redirect('login.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['name']    = $user['name'];
$_SESSION['email']   = $user['email'];
$_SESSION['role']    = $user['role'];

setFlash('success', 'Welcome back, ' . $user['name'] . '!');
redirectToRoleDashboard($user['role']);
