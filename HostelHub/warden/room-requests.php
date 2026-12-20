<?php
/**
 * Warden: Room Change Requests Management
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['warden', 'admin']);

$requests = $pdo->query(
    'SELECT rr.*, u.name AS student_name, sp.register_no,
            cr.room_number AS curr_room, cr.block_name AS curr_block,
            nr.room_number AS req_room, nr.block_name AS req_block, nr.capacity AS req_cap, nr.occupied_beds AS req_occ, nr.status AS req_room_status
     FROM room_requests rr
     INNER JOIN users u ON rr.user_id = u.user_id
     LEFT JOIN student_profiles sp ON rr.user_id = sp.user_id
     INNER JOIN hostel_rooms cr ON rr.current_room_id = cr.room_id
     LEFT JOIN hostel_rooms nr ON rr.requested_room_id = nr.room_id
     ORDER BY FIELD(rr.status, "Pending", "Approved", "Rejected"), rr.request_id DESC'
)->fetchAll();

$pageTitle = 'Room Change Requests';
include __DIR__ . '/../includes/header.php';
?>

<div class="card shadow-xs">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Student Room Change Requests</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Ref No</th>
                        <th>Student</th>
                        <th>Current Room</th>
                        <th>Requested Room</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-end">Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests): foreach ($requests as $r): ?>
                    <tr>
                        <td class="fw-semibold small"><?= e($r['request_ref_no']) ?></td>
                        <td class="small"><strong><?= e($r['student_name']) ?></strong><br><span class="text-muted"><?= e($r['register_no'] ?? '') ?></span></td>
                        <td class="small"><?= e($r['curr_room'] . ' (' . $r['curr_block'] . ')') ?></td>
                        <td class="small">
                            <?php if (!empty($r['req_room'])): ?>
                                <?= e($r['req_room'] . ' (' . $r['req_block'] . ')') ?><br>
                                <span class="text-muted">Occ: <?= (int)$r['req_occ'] ?>/<?= (int)$r['req_cap'] ?> (<?= e($r['req_room_status']) ?>)</span>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= e($r['reason']) ?></td>
                        <td><span class="badge <?= e(statusBadgeClass($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($r['status'] === 'Pending'): ?>
                                <form action="<?= e(url('actions/room-request-action.php')) ?>" method="POST" class="d-inline" data-confirm-submit="Approve room transfer and update occupancy?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
                                    <input type="hidden" name="action" value="Approved">
                                    <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                </form>
                                <form action="<?= e(url('actions/room-request-action.php')) ?>" method="POST" class="d-inline" data-confirm-submit="Reject this room change request?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
                                    <input type="hidden" name="action" value="Rejected">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">Reviewed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="7" class="text-center text-muted small py-4">No room change requests found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
