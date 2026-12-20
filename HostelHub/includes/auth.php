<?php
/**
 * HostelHub Authentication, Session & CSRF Guard
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Returns currently authenticated user array or null.
 */
function currentUser(): ?array
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        return null;
    }
    return [
        'user_id' => (int)$_SESSION['user_id'],
        'name'    => (string)($_SESSION['name'] ?? ''),
        'email'   => (string)($_SESSION['email'] ?? ''),
        'role'    => (string)$_SESSION['role'],
    ];
}

/**
 * Checks if a user is logged in.
 */
function isLoggedIn(): bool
{
    return currentUser() !== null;
}

/**
 * Redirects user to their role-appropriate dashboard.
 */
function redirectToRoleDashboard(string $role): void
{
    switch ($role) {
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'warden':
            redirect('warden/dashboard.php');
            break;
        default:
            redirect('student/dashboard.php');
            break;
    }
}

/**
 * Enforces authentication.
 */
function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        if (isAjaxRequest()) {
            jsonResponse(false, 'Authentication required. Please log in.', [], 401);
        }
        setFlash('warning', 'Please log in to access that page.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Enforces specific role permissions.
 */
function requireRole(array $allowedRoles): array
{
    $user = requireLogin();
    if (!in_array($user['role'], $allowedRoles, true)) {
        if (isAjaxRequest()) {
            jsonResponse(false, 'Access denied: insufficient permissions.', [], 403);
        }
        setFlash('danger', 'Unauthorized access. You do not have permission to view that page.');
        redirectToRoleDashboard($user['role']);
    }
    return $user;
}

/**
 * Generates or retrieves the session CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Renders a hidden CSRF input field.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(getCsrfToken()) . '">';
}

/**
 * Verifies the submitted CSRF token from POST or HTTP header.
 */
function verifyCsrfOrFail(): void
{
    $submitted = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($submitted) || $expected === '' || !hash_equals($expected, $submitted)) {
        if (isAjaxRequest()) {
            jsonResponse(false, 'Invalid or expired security token. Please refresh and try again.', [], 403);
        }
        setFlash('danger', 'Invalid or expired form token. Please try again.');
        $ref = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        header('Location: ' . $ref);
        exit;
    }
}
