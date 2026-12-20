<?php
/**
 * Student Available Hostel Rooms Browser (AJAX-Powered)
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['student']);

$blocks = $pdo->query('SELECT DISTINCT block_name FROM hostel_rooms ORDER BY block_name ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Available Hostel Rooms';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Explore Hostel Accommodation</h5>
                <p class="text-muted small mb-0">Filter rooms dynamically by block, room type, and live availability.</p>
            </div>
            <a href="<?= e(url('student/hostel-application.php')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-house-add me-1"></i> Apply for Hostel Room
            </a>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <label for="filterBlock" class="form-label small fw-medium">Hostel Block</label>
                <select id="filterBlock" class="form-select form-select-sm">
                    <option value="">All Blocks</option>
                    <?php foreach ($blocks as $b): ?>
                        <option value="<?= e($b) ?>"><?= e($b) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="filterRoomType" class="form-label small fw-medium">Room Type</label>
                <select id="filterRoomType" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="Single">Single</option>
                    <option value="Double">Double</option>
                    <option value="Shared">Shared</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="filterStatus" class="form-label small fw-medium">Availability Status</label>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="Available" selected>Available Only</option>
                    <option value="Full">Full</option>
                    <option value="Maintenance">Maintenance</option>
                </select>
            </div>
        </div>
    </div>
</div>

<div id="ajaxRoomsGrid"></div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
