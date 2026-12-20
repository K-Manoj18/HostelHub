<?php
/**
 * Student Admission Application Form & Summary
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['student']);
$userId = $user['user_id'];

$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$profile = $profStmt->fetch();

$admStmt = $pdo->prepare('SELECT * FROM admissions WHERE user_id = ? ORDER BY admission_id DESC LIMIT 1');
$admStmt->execute([$userId]);
$admission = $admStmt->fetch();

$courses = getCourseCatalog();

$pageTitle = 'Student Admission Application';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($admission): ?>
<div class="card shadow-xs mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-file-earmark-check me-2 text-primary"></i>Admission Application Summary</h5>
            <small class="text-muted">Reference No: <strong><?= e($admission['application_no']) ?></strong></small>
        </div>
        <span class="badge fs-6 <?= e(statusBadgeClass($admission['status'])) ?>"><?= e($admission['status']) ?></span>
    </div>
    <div class="card-body">
        <div class="row g-3 small">
            <div class="col-md-4"><span class="text-muted d-block">Student Name</span><strong><?= e($profile['full_name'] ?? $user['name']) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Date of Birth</span><strong><?= e($admission['dob']) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Gender</span><strong><?= e($admission['gender']) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Email ID</span><strong><?= e($user['email']) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Mobile Number</span><strong><?= e($admission['mobile']) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Qualifying Exam &amp; Score</span><strong><?= e($admission['qualifying_exam']) ?> (<?= e($admission['percentage_cgpa']) ?>)</strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Selected Course</span><strong><?= e($admission['course']) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Preferred Mode of Study</span><strong><?= e($admission['study_mode']) ?></strong></div>
            <div class="col-md-4"><span class="text-muted d-block">Total Course Fee</span><strong class="text-primary"><?= e(formatMoney((float)$admission['total_course_fee'])) ?></strong></div>
            <div class="col-12"><span class="text-muted d-block">Address</span><strong><?= e($admission['address']) ?></strong></div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!$admission || $admission['status'] === 'Rejected'): ?>
<div class="card shadow-xs">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0"><?= $admission ? 'Re-submit Admission Form' : 'New Admission Application Form' ?></h5>
        <small class="text-muted">Complete all 10 mandatory admission details accurately.</small>
    </div>
    <div class="card-body p-4">
        <form action="<?= e(url('actions/admission-save.php')) ?>" method="POST" class="js-validate-form" novalidate>
            <?= csrfField() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="admName" class="form-label fw-medium">1. Student Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="admName" name="student_name" value="<?= e($profile['full_name'] ?? $user['name']) ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="admDob" class="form-label fw-medium">2. Date of Birth <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="admDob" name="dob" max="<?= date('Y-m-d', strtotime('-15 years')) ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="admGender" class="form-label fw-medium">3. Gender <span class="text-danger">*</span></label>
                    <select class="form-select" id="admGender" name="gender" required>
                        <option value="">Select...</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="admEmail" class="form-label fw-medium">4. Email ID <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="admEmail" name="email" value="<?= e($user['email']) ?>" required>
                </div>

                <div class="col-md-6">
                    <label for="admMobile" class="form-label fw-medium">5. Mobile Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control js-mobile" id="admMobile" name="mobile" maxlength="10" value="<?= e($profile['mobile'] ?? '') ?>" placeholder="10-digit mobile" required>
                </div>

                <div class="col-12">
                    <label for="admAddress" class="form-label fw-medium">6. Residential Address <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="admAddress" name="address" rows="2" placeholder="House No, Street, City, State, PIN" required><?= e($profile['address'] ?? '') ?></textarea>
                </div>

                <div class="col-md-6">
                    <label for="admExam" class="form-label fw-medium">7. Qualifying Examination <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="admExam" name="qualifying_exam" placeholder="e.g. CBSE Class XII / B.Sc Computer Science" required>
                </div>

                <div class="col-md-6">
                    <label for="admScore" class="form-label fw-medium">8. Percentage / CGPA <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="1" max="100" class="form-control js-score" id="admScore" name="percentage_cgpa" placeholder="e.g. 88.50 or 8.90" required>
                </div>

                <div class="col-md-6">
                    <label for="admissionCourse" class="form-label fw-medium">9. Course Selection <span class="text-danger">*</span></label>
                    <select class="form-select" id="admissionCourse" name="course" required>
                        <option value="">Select Course...</option>
                        <?php foreach ($courses as $courseName => $fee): ?>
                            <option value="<?= e($courseName) ?>" data-fee="<?= e((string)$fee) ?>">
                                <?= e($courseName) ?> (<?= e(formatMoney($fee)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="admStudyMode" class="form-label fw-medium">10. Preferred Mode of Study <span class="text-danger">*</span></label>
                    <select class="form-select" id="admStudyMode" name="study_mode" required>
                        <option value="">Select Mode...</option>
                        <option value="Full-Time">Full-Time</option>
                        <option value="Part-Time">Part-Time</option>
                    </select>
                </div>

                <div class="col-12" id="courseFeeBox" style="display:none;">
                    <div class="alert alert-accent mb-0 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-info-circle me-2"></i>Applicable Annual Course Fee:</span>
                        <strong class="fs-5" id="courseFeePreview">₹0.00</strong>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-send-check me-1"></i> Submit Admission Application
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
