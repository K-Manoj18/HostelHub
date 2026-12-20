<?php
/**
 * Admin: Hostel Rooms CRUD Management
 */
require_once __DIR__ . '/../includes/auth.php';
requireRole(['admin']);

$rooms = $pdo->query('SELECT * FROM hostel_rooms ORDER BY block_name ASC, room_number ASC')->fetchAll();

$editRoom = null;
if (!empty($_GET['edit_id'])) {
    $eStmt = $pdo->prepare('SELECT * FROM hostel_rooms WHERE room_id = ? LIMIT 1');
    $eStmt->execute([(int)$_GET['edit_id']]);
    $editRoom = $eStmt->fetch() ?: null;
}

$pageTitle = 'Manage Hostel Rooms';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><?= $editRoom ? 'Edit Room ' . e($editRoom['room_number']) : 'Add New Hostel Room' ?></h6>
                <?php if ($editRoom): ?>
                    <a href="<?= e(url('admin/rooms.php')) ?>" class="btn btn-sm btn-outline-secondary">Cancel</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <form action="<?= e(url('actions/room-manage.php')) ?>" method="POST" class="js-validate-form" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="<?= $editRoom ? 'update' : 'create' ?>">
                    <?php if ($editRoom): ?>
                        <input type="hidden" name="room_id" value="<?= (int)$editRoom['room_id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="roomNumber" class="form-label fw-medium">Room Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="roomNumber" name="room_number"
                               value="<?= e($editRoom['room_number'] ?? '') ?>" placeholder="e.g. A-105" required>
                    </div>

                    <div class="mb-3">
                        <label for="blockName" class="form-label fw-medium">Block Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="blockName" name="block_name"
                               value="<?= e($editRoom['block_name'] ?? 'Block A (North Wing)') ?>" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="roomType" class="form-label fw-medium">Room Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="roomType" name="room_type" required>
                                <?php foreach (['Single', 'Double', 'Shared'] as $rt): ?>
                                    <option value="<?= $rt ?>" <?= ($editRoom['room_type'] ?? '') === $rt ? 'selected' : '' ?>><?= $rt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="roomCap" class="form-label fw-medium">Capacity <span class="text-danger">*</span></label>
                            <input type="number" min="1" max="10" class="form-control" id="roomCap" name="capacity"
                                   value="<?= e((string)($editRoom['capacity'] ?? 2)) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="hostelFee" class="form-label fw-medium">Annual Hostel Fee (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="1000" class="form-control" id="hostelFee" name="hostel_fee"
                               value="<?= e((string)($editRoom['hostel_fee'] ?? '32000.00')) ?>" required>
                    </div>

                    <div class="mb-4">
                        <label for="roomStatus" class="form-label fw-medium">Room Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="roomStatus" name="status" required>
                            <?php foreach (['Available', 'Full', 'Maintenance'] as $st): ?>
                                <option value="<?= $st ?>" <?= ($editRoom['status'] ?? 'Available') === $st ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-save me-1"></i> <?= $editRoom ? 'Update Room' : 'Add Room' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-xs">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-building-fill-gear me-2 text-teal"></i>All Hostel Rooms (<?= count($rooms) ?>)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Block</th>
                                <th>Type</th>
                                <th>Beds (Occ/Cap)</th>
                                <th>Fee</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $r): ?>
                            <tr>
                                <td class="fw-semibold small"><?= e($r['room_number']) ?></td>
                                <td class="small"><?= e($r['block_name']) ?></td>
                                <td class="small"><?= e($r['room_type']) ?></td>
                                <td class="small"><strong><?= (int)$r['occupied_beds'] ?></strong> / <?= (int)$r['capacity'] ?></td>
                                <td class="small"><?= e(formatMoney((float)$r['hostel_fee'])) ?></td>
                                <td><span class="badge <?= e(statusBadgeClass($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(url('admin/rooms.php?edit_id=' . (int)$r['room_id'])) ?>" class="btn btn-light btn-sm border">Edit</a>
                                    <?php if ((int)$r['occupied_beds'] === 0): ?>
                                    <form action="<?= e(url('actions/room-manage.php')) ?>" method="POST" class="d-inline" data-confirm-submit="Delete room <?= e($r['room_number']) ?>?">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Room has active allocations">In Use</button>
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
