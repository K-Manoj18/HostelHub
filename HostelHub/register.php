<?php
/**
 * HostelHub Student Registration Page
 */
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectToRoleDashboard(currentUser()['role']);
}

$pageTitle = 'Student Registration';
$isPublicPage = true;
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="HostelHub" width="44" height="44" class="mb-2">
                        <h4 class="fw-bold mb-1">Student Registration</h4>
                        <p class="text-muted small mb-0">Create your HostelHub portal account to apply for admission and hostel rooms</p>
                    </div>

                    <form action="<?= e(url('actions/register.php')) ?>" method="POST" class="js-validate-form" novalidate>
                        <?= csrfField() ?>

                        <div class="mb-3">
                            <label for="regName" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="regName" name="name" placeholder="e.g. Ananya Verma" required>
                        </div>

                        <div class="mb-3">
                            <label for="regEmail" class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="regEmail" name="email" placeholder="ananya@college.edu" required>
                        </div>

                        <div class="mb-3">
                            <label for="regMobile" class="form-label fw-medium">Mobile Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control js-mobile" id="regMobile" name="mobile" maxlength="10" placeholder="10-digit mobile number" required>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="regPassword" class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="regPassword" name="password" placeholder="Min. 6 characters" required>
                                    <button class="btn btn-outline-secondary js-toggle-password" type="button" aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="regConfirmPassword" class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="regConfirmPassword" name="confirm_password" placeholder="Re-enter password" required>
                                    <button class="btn btn-outline-secondary js-toggle-password" type="button" aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-accent w-100 py-2 fw-semibold">
                            Create student account
                        </button>
                    </form>

                    <div class="text-center mt-4 small">
                        <span class="text-muted">Already registered?</span>
                        <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-decoration-none">Sign In Here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
