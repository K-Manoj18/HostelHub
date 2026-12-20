<?php
/**
 * Student Profile View & Update (AJAX + Standard Fallback)
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$profile = $profStmt->fetch();

$admStmt = $pdo->prepare('SELECT dob, gender, qualifying_exam, percentage_cgpa, course, study_mode FROM admissions WHERE user_id = ? ORDER BY admission_id DESC LIMIT 1');
$admStmt->execute([$userId]);
$admission = $admStmt->fetch();

$allocatedRoom = getStudentAllocatedRoom($pdo, $userId);

$pageTitle = 'My Student Profile';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-xs mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-vcard me-2 text-primary"></i>Academic &amp; Hostel Summary</h6>
            </div>
            <div class="card-body small">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Registration No</span>
                        <strong><?= e($profile['register_no'] ?? 'N/A') ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Email</span>
                        <strong><?= e($user['email']) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Date of Birth</span>
                        <strong><?= e($admission['dob'] ?? 'Not submitted') ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Gender</span>
                        <strong><?= e($admission['gender'] ?? 'Not submitted') ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Course</span>
                        <strong><?= e($profile['course'] ?: ($admission['course'] ?? 'Not enrolled')) ?></strong>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span class="text-muted">Hostel &amp; Room</span>
                        <strong>
                            <?= $allocatedRoom ? e($allocatedRoom['block_name'] . ' — Room ' . $allocatedRoom['room_number'] . ' (' . $allocatedRoom['room_type'] . ')') : 'Not allocated' ?>
                        </strong>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2 text-teal"></i>Update Personal &amp; Contact Information</h6>
            </div>
            <div class="card-body p-4">
                <form action="<?= e(url('actions/profile-update.php')) ?>" method="POST" id="ajaxProfileForm" class="js-validate-form" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="profName" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="profName" name="full_name" value="<?= e($profile['full_name'] ?? $user['name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="profMobile" class="form-label fw-medium">Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control js-mobile" id="profMobile" name="mobile" maxlength="10" value="<?= e($profile['mobile'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="profAddress" class="form-label fw-medium">Residential Address <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="profAddress" name="address" rows="3" required><?= e($profile['address'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="profAcademic" class="form-label fw-medium">Academic Information / Bio</label>
                        <textarea class="form-control" id="profAcademic" name="academic_details" rows="2" placeholder="Qualifying exam, achievements, or notes"><?= e($profile['academic_details'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
