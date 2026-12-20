<?php
/**
 * HostelHub Role-Based Sidebar Navigation
 */
$user = currentUser();
$role = $user['role'] ?? 'student';
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');

$navItems = [];
if ($role === 'student') {
    $navItems = [
        ['label' => 'Dashboard',           'file' => 'dashboard.php',          'href' => 'student/dashboard.php',          'icon' => 'bi-grid-1x2-fill'],
        ['label' => 'Admission Form',      'file' => 'admission.php',          'href' => 'student/admission.php',          'icon' => 'bi-file-earmark-text-fill'],
        ['label' => 'Available Rooms',     'file' => 'rooms.php',              'href' => 'student/rooms.php',              'icon' => 'bi-building-fill'],
        ['label' => 'Hostel Application',  'file' => 'hostel-application.php', 'href' => 'student/hostel-application.php', 'icon' => 'bi-house-add-fill'],
        ['label' => 'Fee Payment',         'file' => 'fee-payment.php',        'href' => 'student/fee-payment.php',        'icon' => 'bi-credit-card-2-front-fill'],
        ['label' => 'Leave Application',   'file' => 'leave-application.php',  'href' => 'student/leave-application.php',  'icon' => 'bi-calendar2-check-fill'],
        ['label' => 'Room Change Request', 'file' => 'room-request.php',       'href' => 'student/room-request.php',       'icon' => 'bi-arrow-left-right'],
        ['label' => 'Application Status',  'file' => 'application-status.php', 'href' => 'student/application-status.php', 'icon' => 'bi-clipboard2-pulse-fill'],
        ['label' => 'My Profile',          'file' => 'profile.php',            'href' => 'student/profile.php',            'icon' => 'bi-person-badge-fill'],
    ];
} elseif ($role === 'warden') {
    $navItems = [
        ['label' => 'Warden Dashboard',    'file' => 'dashboard.php',           'href' => 'warden/dashboard.php',           'icon' => 'bi-grid-1x2-fill'],
        ['label' => 'Hostel Applications', 'file' => 'hostel-applications.php', 'href' => 'warden/hostel-applications.php', 'icon' => 'bi-journal-check'],
        ['label' => 'Room Allocation',     'file' => 'room-allocation.php',     'href' => 'warden/room-allocation.php',     'icon' => 'bi-door-open-fill'],
        ['label' => 'Leave Requests',      'file' => 'leave-requests.php',      'href' => 'warden/leave-requests.php',      'icon' => 'bi-calendar-event-fill'],
        ['label' => 'Room Change Requests','file' => 'room-requests.php',       'href' => 'warden/room-requests.php',       'icon' => 'bi-arrow-left-right'],
    ];
} elseif ($role === 'admin') {
    $navItems = [
        ['label' => 'Admin Dashboard',     'file' => 'dashboard.php',     'href' => 'admin/dashboard.php',     'icon' => 'bi-speedometer2'],
        ['label' => 'Students Directory',  'file' => 'students.php',      'href' => 'admin/students.php',      'icon' => 'bi-people-fill'],
        ['label' => 'Admissions',          'file' => 'admissions.php',    'href' => 'admin/admissions.php',    'icon' => 'bi-file-earmark-check-fill'],
        ['label' => 'Hostel Rooms',        'file' => 'rooms.php',         'href' => 'admin/rooms.php',         'icon' => 'bi-building-fill-gear'],
        ['label' => 'Fee Payments',        'file' => 'payments.php',      'href' => 'admin/payments.php',      'icon' => 'bi-cash-stack'],
        ['label' => 'Faculty & Admins',    'file' => 'faculty-users.php', 'href' => 'admin/faculty-users.php', 'icon' => 'bi-person-gear'],
        ['label' => 'Reports',             'file' => 'reports.php',       'href' => 'admin/reports.php',       'icon' => 'bi-bar-chart-line-fill'],
    ];
}
?>
<aside class="app-sidebar no-print" id="appSidebar">
    <div class="sidebar-brand d-flex align-items-center justify-content-between px-3 py-3 border-bottom sidebar-divider">
        <a href="<?= e(url('index.php')) ?>" class="d-flex align-items-center gap-2 text-dark text-decoration-none fw-bold fs-5">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="HostelHub Logo" width="28" height="28">
            <span>HostelHub</span>
        </a>
        <button class="btn btn-sm btn-outline-primary d-lg-none" type="button" id="sidebarClose" aria-label="Close Sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-nav p-3">
        <div class="sidebar-portal-label small fw-semibold px-2 mb-2">
            <?= e(ucfirst($role)) ?> portal
        </div>
        <ul class="nav flex-column gap-1">
            <?php foreach ($navItems as $item): ?>
                <?php $active = ($currentScript === $item['file']); ?>
                <li class="nav-item">
                    <a class="nav-link sidebar-link <?= $active ? 'active' : '' ?>" href="<?= e(url($item['href'])) ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="mt-auto p-3 border-top sidebar-divider">
        <a href="<?= e(url('index.php')) ?>" class="nav-link sidebar-link small">
            <i class="bi bi-house-door"></i>
            <span>Public Home</span>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop"></div>
