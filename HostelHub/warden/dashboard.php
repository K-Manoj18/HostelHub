<?php
/**
 * Hostel Warden Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole(['warden', 'admin']);

$pendingHostel = (int)$pdo->query("SELECT COUNT(*) FROM hostel_applications WHERE status = 'Pending'")->fetchColumn();
$availableRooms = (int)$pdo->query("SELECT COUNT(*) FROM hostel_rooms WHERE status = 'Available' AND occupied_beds < capacity")->fetchColumn();
$occupancyStats = $pdo->query("SELECT COALESCE(SUM(occupied_beds),0) AS occ, COALESCE(SUM(capacity),0) AS cap FROM hostel_rooms")->fetch();
$pendingLeaves = (int)$pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status = 'Pending'")->fetchColumn();
$pendingRoomReqs = (int)$pdo->query("SELECT COUNT(*) FROM room_requests WHERE status = 'Pending'")->fetchColumn();

$recentApps = $pdo->query(
    'SELECT ha.*, u.name AS student_name, sp.register_no, hr.room_number
     FROM hostel_applications ha
     INNER JOIN users u ON ha.user_id = u.user_id
     LEFT JOIN student_profiles sp ON ha.user_id = sp.user_id
     LEFT JOIN hostel_rooms hr ON ha.room_id = hr.room_id
     ORDER BY ha.hostel_app_id DESC LIMIT 6'
)->fetchAll();

$recentLeaves = $pdo->query(
    "SELECT la.*, u.name AS student_name
     FROM leave_applications la
     INNER JOIN users u ON la.user_id = u.user_id
     WHERE la.status = 'Pending'
     ORDER BY la.leave_id DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Warden Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Pending hostel apps</span>
                    <span class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-journal-check"></i></span>
                </div>
                <h3 class="fw-bold mb-1"><?= $pendingHostel ?></h3>
                <a href="<?= e(url('warden/hostel-applications.php')) ?>" class="small text-decoration-none">Review applications</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Available rooms</span>
                    <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-door-open-fill"></i></span>
                </div>
                <h3 class="fw-bold mb-1"><?= $availableRooms ?></h3>
                <a href="<?= e(url('warden/room-allocation.php')) ?>" class="small text-decoration-none">Allocate rooms</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Current occupancy</span>
                    <span class="kpi-icon bg-light text-dark border"><i class="bi bi-people-fill"></i></span>
                </div>
                <h3 class="fw-bold mb-1"><?= (int)$occupancyStats['occ'] ?> / <?= (int)$occupancyStats['cap'] ?></h3>
                <span class="small text-muted">Occupied beds of total capacity</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card shadow-xs h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted small fw-medium">Pending requests</span>
                    <span class="kpi-icon bg-light text-dark border"><i class="bi bi-bell-fill"></i></span>
                </div>
                <h3 class="fw-bold mb-1"><?= $pendingLeaves + $pendingRoomReqs ?></h3>
                <span class="small text-muted"><?= $pendingLeaves ?> leave, <?= $pendingRoomReqs ?> room change</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Recent Hostel Applications</h6>
                <a href="<?= e(url('warden/hostel-applications.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Ref No</th><th>Student</th><th>Pref. Type</th><th>Room</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if ($recentApps): foreach ($recentApps as $app): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($app['application_no']) ?></td>
                                <td class="small"><?= e($app['student_name']) ?><br><span class="text-muted"><?= e($app['register_no'] ?? '') ?></span></td>
                                <td class="small"><?= e($app['preferred_room_type']) ?></td>
                                <td class="small"><?= e($app['room_number'] ?? 'Unassigned') ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($app['status'])) ?>"><?= e($app['status']) ?></span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center text-muted small py-3">No hostel applications yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-xs h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Pending Leave Requests</h6>
                <a href="<?= e(url('warden/leave-requests.php')) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="card-body p-0">
                <?php if ($recentLeaves): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentLeaves as $lv): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="small"><?= e($lv['student_name']) ?></strong>
                            <span class="badge bg-warning-subtle text-warning-emphasis"><?= e($lv['leave_type']) ?></span>
                        </div>
                        <div class="small text-muted"><?= e($lv['start_date']) ?> to <?= e($lv['end_date']) ?> &bull; <?= e($lv['leave_ref_no']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="p-4 text-center text-muted small">All leave requests are up to date.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
