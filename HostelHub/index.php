<?php
/**
 * HostelHub Public Home Page (Charcoal + Orange Theme)
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Welcome to HostelHub';
$isPublicPage = true;

// Fetch live room availability summary from MySQL
$roomSummaryStmt = $pdo->query(
    "SELECT room_type,
            COUNT(*) AS total_rooms,
            COALESCE(SUM(capacity - occupied_beds), 0) AS free_beds,
            MIN(hostel_fee) AS min_fee
     FROM hostel_rooms
     WHERE status != 'Maintenance'
     GROUP BY room_type
     ORDER BY min_fee DESC"
);
$roomSummaries = $roomSummaryStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section (Adapts to Light and Dark Themes) -->
<section class="hero-charcoal py-5">
    <div class="container py-lg-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <span class="badge hero-badge rounded-pill px-3 py-2 mb-3 fw-semibold">
                    College Hostel and Student Services
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    HostelHub Management Portal
                </h1>
                <p class="hero-subtitle fs-5 mb-4 mx-auto">
                    Submit admission and hostel applications, track room allocations, pay fees with printable receipts, and manage leave requests in one centralized portal.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <?php if (isLoggedIn()): $u = currentUser(); ?>
                        <a href="<?= e(url($u['role'] . '/dashboard.php')) ?>" class="btn btn-accent px-4 py-2">
                            Open my dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= e(url('register.php')) ?>" class="btn btn-accent px-4 py-2">
                            Create student account
                        </a>
                        <a href="<?= e(url('login.php')) ?>" class="btn btn-primary px-4 py-2 fw-medium">
                            Sign in
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Live Accommodation Ledger -->
<section id="rooms" class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h2 class="h4 fw-bold mb-1">Hostel rooms and annual tariff</h2>
                <p class="editorial-lead small mb-0">
                    Live bed counts and standard annual hostel fees pulled directly from the campus room register.
                </p>
            </div>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-outline-primary btn-sm">Apply for room</a>
        </div>

        <?php if (!empty($roomSummaries)): ?>
        <div class="table-responsive border rounded-2">
            <table class="table table-hover ledger-table mb-0">
                <thead>
                    <tr>
                        <th>Room type</th>
                        <th>Accommodation details</th>
                        <th>Active rooms</th>
                        <th>Free beds</th>
                        <th class="text-end">Annual fee</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roomSummaries as $rs): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($rs['room_type']) ?></td>
                        <td class="small text-muted">
                            <?php if ($rs['room_type'] === 'Single'): ?>
                                Private 1-bed room with study desk and wardrobe
                            <?php elseif ($rs['room_type'] === 'Double'): ?>
                                Two-bed furnished room with personal storage
                            <?php else: ?>
                                Shared 3 to 4-bed wing accommodation
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= (int)$rs['total_rooms'] ?></td>
                        <td class="small fw-semibold text-success"><?= max(0, (int)$rs['free_beds']) ?></td>
                        <td class="text-end fw-semibold"><?= e(formatMoney((float)$rs['min_fee'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="border rounded-2 p-4 text-muted small">
            Room availability will appear once hostel rooms are configured by an administrator.
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Editorial Two-Column Facilities + Sequential Application Timeline -->
<section id="facilities" class="py-5">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-6">
                <h2 class="h4 fw-bold mb-1">Campus hostel facilities</h2>
                <p class="editorial-lead small mb-4">
                    Core services available to every resident student across all hostel blocks.
                </p>

                <div class="facility-list-item d-flex gap-3 align-items-start">
                    <i class="bi bi-wifi text-accent fs-5 mt-1"></i>
                    <div>
                        <h3 class="h6 fw-bold mb-1">Campus Wi-Fi and study halls</h3>
                        <p class="text-muted small mb-0">High-speed fiber network across every block with dedicated quiet study lounges.</p>
                    </div>
                </div>
                <div class="facility-list-item d-flex gap-3 align-items-start">
                    <i class="bi bi-shield-check text-accent fs-5 mt-1"></i>
                    <div>
                        <h3 class="h6 fw-bold mb-1">Warden supervision and leave tracking</h3>
                        <p class="text-muted small mb-0">Digital leave requests and room change approvals handled directly by block wardens.</p>
                    </div>
                </div>
                <div class="facility-list-item d-flex gap-3 align-items-start">
                    <i class="bi bi-receipt text-accent fs-5 mt-1"></i>
                    <div>
                        <h3 class="h6 fw-bold mb-1">Course and hostel fee receipts</h3>
                        <p class="text-muted small mb-0">Clear fee summaries showing total payable, paid, and pending balances with printable receipts.</p>
                    </div>
                </div>
                <div class="facility-list-item d-flex gap-3 align-items-start">
                    <i class="bi bi-building text-accent fs-5 mt-1"></i>
                    <div>
                        <h3 class="h6 fw-bold mb-1">Capacity-checked room allocation</h3>
                        <p class="text-muted small mb-0">Real-time bed counts prevent overbooking and keep room occupancy records accurate.</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-6" id="workflow">
                <h2 class="h4 fw-bold mb-1">How admission and check-in work</h2>
                <p class="editorial-lead small mb-4">
                    Four sequential steps from creating a student account to moving into an allocated room.
                </p>

                <div class="bg-white border rounded-2 p-4">
                    <div class="step-timeline-item">
                        <span class="step-marker">1</span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Register and submit admission</h3>
                            <p class="text-muted small mb-0">Create your student account and complete your 10-field academic admission form.</p>
                        </div>
                    </div>
                    <div class="step-timeline-item">
                        <span class="step-marker">2</span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Apply for hostel accommodation</h3>
                            <p class="text-muted small mb-0">Check live bed availability by block and submit your preferred room type.</p>
                        </div>
                    </div>
                    <div class="step-timeline-item">
                        <span class="step-marker">3</span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Warden reviews and allocates a room</h3>
                            <p class="text-muted small mb-0">Your hostel warden verifies room capacity and assigns your block and room number.</p>
                        </div>
                    </div>
                    <div class="step-timeline-item">
                        <span class="step-marker">4</span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">Pay fees and manage hostel services</h3>
                            <p class="text-muted small mb-0">Settle course or hostel fees, print receipts, and submit leave or room change requests.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Portal Access Section at Bottom -->
<section id="portal-access" class="py-5 bg-white border-top">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-5">
                <h2 class="h4 fw-bold mb-1">Portal access</h2>
                <p class="editorial-lead small mb-3">
                    Sign in with a student, hostel warden, or administrator account to review each role dashboard.
                </p>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-primary px-4 fw-medium">
                    Go to sign in
                </a>
            </div>
            <div class="col-lg-7">
                <div class="table-responsive border rounded-2">
                    <table class="table table-sm mb-0 small ledger-table">
                        <thead>
                            <tr>
                                <th>Role</th>
                                <th>Email</th>
                                <th class="text-end">Password</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Student</td>
                                <td>student@hostelhub.edu</td>
                                <td class="text-end">Student@123</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Warden</td>
                                <td>warden@hostelhub.edu</td>
                                <td class="text-end">Warden@123</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Admin</td>
                                <td>admin@hostelhub.edu</td>
                                <td class="text-end">Admin@123</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
