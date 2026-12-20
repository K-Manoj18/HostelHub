<?php
/**
 * HostelHub Shared Helper Functions
 */

declare(strict_types=1);

/**
 * Escapes output safely for HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Builds an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return (BASE_URL !== '' ? BASE_URL : '') . '/index.php';
    }
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $clean;
}

/**
 * Redirects to an application path and terminates execution.
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Sends a JSON response and terminates execution.
 */
function jsonResponse(bool $success, string $message, array $data = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $data));
    exit;
}

/**
 * Detects whether current request expects JSON (AJAX).
 */
function isAjaxRequest(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Stores a flash notification in the session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the flash notification.
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generates a unique reference number with a given prefix.
 */
function generateReferenceNo(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/**
 * Generates a unique student registration number.
 */
function generateRegisterNo(PDO $pdo): string
{
    do {
        $reg = 'REG' . date('Y') . random_int(1000, 9999);
        $stmt = $pdo->prepare('SELECT 1 FROM student_profiles WHERE register_no = ? LIMIT 1');
        $stmt->execute([$reg]);
    } while ($stmt->fetchColumn());
    return $reg;
}

/**
 * Course catalog and official semester/annual course fees.
 */
function getCourseCatalog(): array
{
    return [
        'B.Tech Computer Science'       => 85000.00,
        'B.Tech Electronics & Comm.'    => 80000.00,
        'B.Tech Mechanical Engineering' => 78000.00,
        'B.Sc Data Science'             => 65000.00,
        'BCA (Computer Applications)'   => 60000.00,
        'MCA (Master of Comp. App.)'    => 75000.00,
        'MBA (Business Administration)' => 95000.00,
    ];
}

/**
 * Room type base fees (reference rates).
 */
function getRoomTypeCatalog(): array
{
    return [
        'Single' => ['label' => 'Single Room (1 Bed)', 'rate' => 45000.00],
        'Double' => ['label' => 'Double Room (2 Beds)', 'rate' => 32000.00],
        'Shared' => ['label' => 'Shared Room (3-4 Beds)', 'rate' => 22000.00],
    ];
}

/**
 * Formats currency cleanly in INR.
 */
function formatMoney(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

/**
 * Returns Bootstrap badge class for common statuses.
 */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Approved', 'Success', 'Available' => 'bg-success-subtle text-success border border-success-subtle',
        'Pending'                          => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Rejected', 'Failed', 'Full'       => 'bg-danger-subtle text-danger border border-danger-subtle',
        'Maintenance'                      => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        default                            => 'bg-light text-dark border',
    };
}

/**
 * Calculates total payable fee, paid fee, and pending fee for a student.
 * Total payable fee = Course fee + Approved hostel fee.
 * Paid fee = Sum of successful payments.
 * Pending fee = Total payable fee - Paid fee.
 */
function getStudentFeeSummary(PDO $pdo, int $userId): array
{
    // Latest non-rejected admission course fee
    $admStmt = $pdo->prepare(
        "SELECT total_course_fee, status, course, application_no
         FROM admissions
         WHERE user_id = ? AND status != 'Rejected'
         ORDER BY admission_id DESC LIMIT 1"
    );
    $admStmt->execute([$userId]);
    $admission = $admStmt->fetch();
    $courseFee = $admission ? (float)$admission['total_course_fee'] : 0.0;

    // Approved hostel application fee
    $hostelStmt = $pdo->prepare(
        "SELECT hostel_fee, room_id, application_no, status
         FROM hostel_applications
         WHERE user_id = ? AND status = 'Approved'
         ORDER BY hostel_app_id DESC LIMIT 1"
    );
    $hostelStmt->execute([$userId]);
    $hostelApp = $hostelStmt->fetch();
    $hostelFee = $hostelApp ? (float)$hostelApp['hostel_fee'] : 0.0;

    // Sum of successful payments
    $paidStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE user_id = ? AND status = 'Success'"
    );
    $paidStmt->execute([$userId]);
    $paidFee = (float)$paidStmt->fetchColumn();

    $totalFee = $courseFee + $hostelFee;
    $pendingFee = max(0.0, round($totalFee - $paidFee, 2));

    return [
        'course_fee'  => $courseFee,
        'hostel_fee'  => $hostelFee,
        'total_fee'   => $totalFee,
        'paid_fee'    => $paidFee,
        'pending_fee' => $pendingFee,
    ];
}

/**
 * Retrieves the student's current allocated room (if any).
 */
function getStudentAllocatedRoom(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT ha.hostel_app_id, ha.application_no, ha.preferred_room_type, ha.hostel_fee, ha.status AS app_status,
                hr.room_id, hr.room_number, hr.block_name, hr.room_type, hr.capacity, hr.occupied_beds, hr.status AS room_status
         FROM hostel_applications ha
         INNER JOIN hostel_rooms hr ON ha.room_id = hr.room_id
         WHERE ha.user_id = ? AND ha.status = 'Approved' AND ha.room_id IS NOT NULL
         ORDER BY ha.hostel_app_id DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Updates room status consistently based on capacity and occupied beds,
 * preserving 'Maintenance' if set.
 */
function syncRoomStatus(PDO $pdo, int $roomId, bool $forceOperational = false): void
{
    $stmt = $pdo->prepare('SELECT capacity, occupied_beds, status FROM hostel_rooms WHERE room_id = ?');
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
    if (!$room) {
        return;
    }

    if ($room['status'] === 'Maintenance' && !$forceOperational) {
        return;
    }

    $newStatus = ((int)$room['occupied_beds'] >= (int)$room['capacity']) ? 'Full' : 'Available';
    $upd = $pdo->prepare('UPDATE hostel_rooms SET status = ? WHERE room_id = ?');
    $upd->execute([$newStatus, $roomId]);
}

/**
 * Validates Indian 10-digit mobile number (or 10-15 digit phone).
 */
function isValidMobile(string $mobile): bool
{
    return (bool)preg_match('/^[6-9][0-9]{9}$/', $mobile);
}
