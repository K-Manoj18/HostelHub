<?php
/**
 * Action: Manage Warden & Admin Accounts
 */
require_once __DIR__ . '/../includes/auth.php';
$currentAdmin = requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/faculty-users.php');
}

verifyCsrfOrFail();

$action = trim((string)($_POST['action'] ?? ''));

if ($action === 'create') {
    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $role     = trim((string)($_POST['role'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['warden', 'admin'], true) || strlen($password) < 6) {
        setFlash('danger', 'Please enter valid name, email, role, and password (min 6 chars).');
        redirect('admin/faculty-users.php');
    }

    $dup = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
    $dup->execute([$email]);
    if ($dup->fetchColumn()) {
        setFlash('danger', 'An account with this email already exists.');
        redirect('admin/faculty-users.php');
    }

    $ins = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $ins->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    setFlash('success', ucfirst($role) . " account created for {$name}.");
} elseif ($action === 'delete') {
    $targetId = (int)($_POST['user_id'] ?? 0);
    if ($targetId <= 0 || $targetId === $currentAdmin['user_id']) {
        setFlash('danger', 'You cannot remove your own active administrator account.');
        redirect('admin/faculty-users.php');
    }

    $del = $pdo->prepare("DELETE FROM users WHERE user_id = ? AND role IN ('warden', 'admin')");
    $del->execute([$targetId]);
    setFlash('success', 'Staff account removed.');
}

redirect('admin/faculty-users.php');
