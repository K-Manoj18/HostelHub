<?php
/**
 * HostelHub Login Page
 */
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectToRoleDashboard(currentUser()['role']);
}

$pageTitle = 'Portal Login';
$isPublicPage = true;
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="HostelHub" width="44" height="44" class="mb-2">
                        <h4 class="fw-bold mb-1">Welcome Back</h4>
                        <p class="text-muted small mb-0">Sign in to your Student, Warden, or Admin portal</p>
                    </div>

                    <form action="<?= e(url('actions/login.php')) ?>" method="POST" class="js-validate-form" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="loginEmail" class="form-label fw-medium">Email Address</label>
                            <input type="email" class="form-control" id="loginEmail" name="email" placeholder="you@hostelhub.edu" required autofocus>
                        </div>

                        <div class="mb-4">
                            <label for="loginPassword" class="form-label fw-medium">Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="loginPassword" name="password" placeholder="Enter your password" required>
                                <button class="btn btn-outline-secondary js-toggle-password" type="button" aria-label="Show password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            Sign in
                        </button>
                    </form>

                    <div class="text-center mt-4 small">
                        <span class="text-muted">New student?</span>
                        <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none">Create Student Account</a>
                    </div>

                    <hr class="my-4">
                    <div class="bg-light rounded-3 p-3 small text-muted">
                        <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle me-1"></i>Demo Credentials</div>
                        <div>Student: <code>student@hostelhub.edu</code> / <code>Student@123</code></div>
                        <div>Warden: <code>warden@hostelhub.edu</code> / <code>Warden@123</code></div>
                        <div>Admin: <code>admin@hostelhub.edu</code> / <code>Admin@123</code></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
