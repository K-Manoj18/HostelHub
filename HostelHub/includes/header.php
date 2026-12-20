<?php
/**
 * HostelHub Global HTML Header & Layout Shell
 * Expected optional variables: $pageTitle (string), $isPublicPage (bool)
 */
$pageTitle = $pageTitle ?? 'HostelHub — College Hostel & Student Services';
$isPublicPage = $isPublicPage ?? false;
$user = currentUser();
$flash = getFlash();
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <title><?= e($pageTitle) ?> | HostelHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '2' ?>" rel="stylesheet">
    <script>
        (function () {
            var saved = 'light';
            try {
                saved = localStorage.getItem('hostelhub_theme') || 'light';
            } catch (e) {}
            if (saved !== 'dark' && saved !== 'light') saved = 'light';
            document.documentElement.setAttribute('data-theme', saved);
            document.documentElement.setAttribute('data-bs-theme', saved);

            function syncThemeIcons(theme) {
                var isDark = theme === 'dark';
                var btns = document.querySelectorAll('.js-theme-toggle');
                for (var i = 0; i < btns.length; i++) {
                    var icon = btns[i].querySelector('i');
                    if (icon) {
                        icon.classList.toggle('bi-moon', !isDark);
                        icon.classList.toggle('bi-sun', isDark);
                    }
                    var label = isDark ? 'Switch to light theme' : 'Switch to dark theme';
                    btns[i].setAttribute('aria-label', label);
                    btns[i].setAttribute('title', label);
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
                syncThemeIcons(current);
            });

            document.addEventListener('click', function (e) {
                var btn = e.target.closest ? e.target.closest('.js-theme-toggle') : null;
                if (!btn) return;
                var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
                var next = current === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                document.documentElement.setAttribute('data-bs-theme', next);
                try {
                    localStorage.setItem('hostelhub_theme', next);
                } catch (err) {}
                syncThemeIcons(next);
            });
        })();
        window.HOSTELHUB_CONFIG = {
            baseUrl: <?= json_encode(BASE_URL) ?>,
            csrfToken: <?= json_encode($csrfToken) ?>
        };
    </script>
</head>
<body class="<?= $isPublicPage ? 'public-body' : 'app-body' ?>">

<?php if ($isPublicPage): ?>
<nav class="navbar navbar-expand-lg navbar-light public-navbar sticky-top no-print">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="<?= e(url('index.php')) ?>">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="HostelHub Logo" width="30" height="30">
            <span>HostelHub</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>#facilities">Facilities</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>#rooms">Room Types</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>#workflow">How It Works</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm px-2 js-theme-toggle" aria-label="Switch to dark theme" title="Switch theme">
                    <i class="bi bi-moon"></i>
                </button>
                <?php if ($user): ?>
                    <a href="<?= e(url($user['role'] . '/dashboard.php')) ?>" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-speedometer2 me-1"></i> Go to Dashboard
                    </a>
                    <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline-secondary btn-sm px-3">Logout</a>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-outline-primary btn-sm px-3">Login</a>
                    <a href="<?= e(url('register.php')) ?>" class="btn btn-accent btn-sm px-3">Student Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<?php else: ?>
<div class="app-wrapper">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar bg-white border-bottom px-3 px-lg-4 py-2 d-flex align-items-center justify-content-between no-print">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light btn-sm d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h6 mb-0 fw-bold text-dark"><?= e($pageTitle) ?></h1>
                    <small class="text-muted d-none d-sm-inline">College Hostel &amp; Student Services Portal</small>
                </div>
            </div>
            <?php if ($user): ?>
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-primary btn-sm px-2 js-theme-toggle" aria-label="Switch to dark theme" title="Switch theme">
                    <i class="bi bi-moon"></i>
                </button>
                <div class="text-end d-none d-sm-block">
                    <div class="fw-semibold small text-dark"><?= e($user['name']) ?></div>
                    <span class="badge rounded-pill text-uppercase role-pill role-<?= e($user['role']) ?>"><?= e($user['role']) ?></span>
                </div>
                <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline-danger btn-sm" data-confirm="Are you sure you want to log out?">
                    <i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-md-inline">Logout</span>
                </a>
            </div>
            <?php endif; ?>
        </header>
        <main class="app-content p-3 p-lg-4">
<?php endif; ?>

<?php if ($flash): ?>
<div class="<?= $isPublicPage ? 'container mt-3' : '' ?> no-print">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-xs border-0" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i><?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
</div>
<?php endif; ?>
