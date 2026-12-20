<?php
/**
 * Admin: Manage Warden & Administrator Accounts
 */
require_once __DIR__ . '/../includes/auth.php';
$currentAdmin = requireRole(['admin']);

$staffUsers = $pdo->query(
    "SELECT user_id, name, email, role, created_at
     FROM users
     WHERE role IN ('warden', 'admin')
     ORDER BY role ASC, user_id ASC"
)->fetchAll();

$pageTitle = 'Warden & Admin Accounts';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-plus-fill me-2 text-primary"></i>Create Staff Account</h6>
            </div>
            <div class="card-body p-4">
                <form action="<?= e(url('actions/user-manage.php')) ?>" method="POST" class="js-validate-form" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">
                        <label for="staffName" class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="staffName" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label for="staffEmail" class="form-label fw-medium">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="staffEmail" name="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="staffRole" class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                        <select class="form-select" id="staffRole" name="role" required>
                            <option value="warden">Hostel Warden</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="staffPassword" class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="staffPassword" name="password" minlength="6" placeholder="Min. 6 characters" required>
                            <button class="btn btn-outline-secondary js-toggle-password" type="button" aria-label="Show password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Create Account
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-gear me-2 text-teal"></i>Active Wardens &amp; Administrators</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffUsers as $su): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($su['name']) ?></td>
                                <td class="small"><?= e($su['email']) ?></td>
                                <td><span class="badge rounded-pill text-uppercase role-pill role-<?= e($su['role']) ?>"><?= e($su['role']) ?></span></td>
                                <td class="small text-muted"><?= e(date('d M Y', strtotime($su['created_at']))) ?></td>
                                <td class="text-end">
                                    <?php if ((int)$su['user_id'] !== $currentAdmin['user_id']): ?>
                                    <form action="<?= e(url('actions/user-manage.php')) ?>" method="POST" class="d-inline" data-confirm-submit="Delete account for <?= e($su['name']) ?>?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= (int)$su['user_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                    </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Current Session</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
