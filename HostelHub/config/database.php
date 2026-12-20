<?php
/**
 * HostelHub Database Configuration & Connection (PDO)
 */

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'HostelHub');
}

// Compute base URL dynamically so the app works at /HostelHub/ or document root /
if (!defined('BASE_URL')) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $basePath = '';
    if ($docRoot !== '' && $projectRoot !== false && strpos($projectRoot, $docRoot) === 0) {
        $basePath = substr($projectRoot, strlen($docRoot));
    }
    $basePath = '/' . trim((string)$basePath, '/');
    if ($basePath === '/') {
        $basePath = '';
    }
    define('BASE_URL', $basePath);
}

$httpHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$isLocalhost = ($httpHost === '' || strpos($httpHost, 'localhost') === 0 || strpos($httpHost, '127.0.0.1') === 0);

if ($isLocalhost) {
    $dbHost = getenv('HOSTELHUB_DB_HOST') ?: '127.0.0.1';
    $dbName = getenv('HOSTELHUB_DB_NAME') ?: 'hostelhub_db';
    $dbUser = getenv('HOSTELHUB_DB_USER') ?: 'root';
    $dbPass = getenv('HOSTELHUB_DB_PASS') !== false ? getenv('HOSTELHUB_DB_PASS') : '';
} else {
    $dbHost = getenv('HOSTELHUB_DB_HOST') ?: 'sql305.infinityfree.com';
    $dbName = getenv('HOSTELHUB_DB_NAME') ?: 'if0_43719702_hostelhub';
    $dbUser = getenv('HOSTELHUB_DB_USER') ?: 'if0_43719702';
    $dbPass = getenv('HOSTELHUB_DB_PASS') !== false ? getenv('HOSTELHUB_DB_PASS') : 'xntCfGvAyAhdQkc';
}
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";
$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
       . '<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">'
       . '<div class="card shadow-sm border-0 p-4" style="max-width:540px;">'
       . '<h4 class="text-danger mb-2">Database Connection Failed</h4>'
       . '<p class="text-muted mb-3">HostelHub could not connect to MySQL (<code>' . htmlspecialchars($dbName, ENT_QUOTES, 'UTF-8') . '</code>). '
       . 'Please ensure MySQL is running and <code>database/hostelhub.sql</code> has been imported.</p>'
       . '<div class="small text-secondary bg-light p-2 rounded border">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>'
       . '</div></body></html>';
    exit;
}

/**
 * Seeds initial demo accounts and sample data once if the users table is empty.
 * Uses native PHP password_hash() for all credentials.
 */
function ensureDemoSeeded(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $pdo->beginTransaction();

        // Insert demo Admin, Warden, and Student
        $userStmt = $pdo->prepare(
            'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
        );

        $userStmt->execute(['Dr. Rajesh Nair', 'admin@hostelhub.edu', password_hash('Admin@123', PASSWORD_DEFAULT), 'admin']);
        $userStmt->execute(['Prof. Meera Sharma', 'warden@hostelhub.edu', password_hash('Warden@123', PASSWORD_DEFAULT), 'warden']);
        $userStmt->execute(['Aarav Patel', 'student@hostelhub.edu', password_hash('Student@123', PASSWORD_DEFAULT), 'student']);
        $studentId = (int)$pdo->lastInsertId();

        // Ensure sample rooms exist if SQL was imported without seed rows
        $roomCount = (int)$pdo->query('SELECT COUNT(*) FROM hostel_rooms')->fetchColumn();
        if ($roomCount === 0) {
            $roomStmt = $pdo->prepare(
                'INSERT INTO hostel_rooms (room_number, block_name, room_type, capacity, occupied_beds, hostel_fee, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $defaultRooms = [
                ['A-101', 'Block A (North Wing)', 'Single', 1, 0, 45000.00, 'Available'],
                ['A-102', 'Block A (North Wing)', 'Single', 1, 0, 45000.00, 'Available'],
                ['A-201', 'Block A (North Wing)', 'Double', 2, 0, 32000.00, 'Available'],
                ['B-101', 'Block B (Central Wing)', 'Double', 2, 0, 32000.00, 'Available'],
                ['B-201', 'Block B (Central Wing)', 'Shared', 4, 0, 22000.00, 'Available'],
                ['C-101', 'Block C (Scholars Wing)', 'Single', 1, 0, 48000.00, 'Available'],
            ];
            foreach ($defaultRooms as $r) {
                $roomStmt->execute($r);
            }
        }

        // Profile for demo student
        $profileStmt = $pdo->prepare(
            'INSERT INTO student_profiles (user_id, register_no, full_name, email, mobile, address, course, academic_details)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $profileStmt->execute([
            $studentId,
            'REG2026001',
            'Aarav Patel',
            'student@hostelhub.edu',
            '9876543210',
            '42 Lakeview Avenue, Bengaluru, Karnataka',
            'B.Tech Computer Science',
            'Higher Secondary (CBSE) - 92.40% | Full-Time'
        ]);

        // Approved admission for demo student
        $admStmt = $pdo->prepare(
            'INSERT INTO admissions (user_id, application_no, dob, gender, mobile, address, qualifying_exam, percentage_cgpa, course, study_mode, total_course_fee, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $admStmt->execute([
            $studentId,
            'ADM-2026-1001',
            '2005-05-14',
            'Male',
            '9876543210',
            '42 Lakeview Avenue, Bengaluru, Karnataka',
            'CBSE Class XII',
            92.40,
            'B.Tech Computer Science',
            'Full-Time',
            85000.00,
            'Approved'
        ]);

        // Allocate A-201 to demo student if available
        $roomRow = $pdo->query("SELECT room_id, hostel_fee, capacity, occupied_beds FROM hostel_rooms WHERE room_number = 'A-201' LIMIT 1")->fetch();
        if ($roomRow) {
            $roomId = (int)$roomRow['room_id'];
            $hostelFee = (float)$roomRow['hostel_fee'];

            $haStmt = $pdo->prepare(
                'INSERT INTO hostel_applications (user_id, application_no, preferred_room_type, room_id, application_date, status, hostel_fee)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $haStmt->execute([
                $studentId,
                'HST-2026-1001',
                'Double',
                $roomId,
                date('Y-m-d', strtotime('-10 days')),
                'Approved',
                $hostelFee
            ]);

            $newOcc = (int)$roomRow['occupied_beds'] + 1;
            $newStatus = $newOcc >= (int)$roomRow['capacity'] ? 'Full' : 'Available';
            $updRoom = $pdo->prepare('UPDATE hostel_rooms SET occupied_beds = ?, status = ? WHERE room_id = ?');
            $updRoom->execute([$newOcc, $newStatus, $roomId]);
        }

        // One simulated payment for demo student
        $payStmt = $pdo->prepare(
            'INSERT INTO fee_payments (user_id, receipt_no, fee_type, amount, payment_method, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $payStmt->execute([
            $studentId,
            'RCP-2026-1001',
            'Course',
            50000.00,
            'UPI',
            'Success'
        ]);

        // One sample leave request for demo student
        $leaveStmt = $pdo->prepare(
            'INSERT INTO leave_applications (user_id, leave_ref_no, register_no, leave_type, start_date, end_date, reason, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $leaveStmt->execute([
            $studentId,
            'LVE-2026-1001',
            'REG2026001',
            'Home Visit',
            date('Y-m-d', strtotime('+5 days')),
            date('Y-m-d', strtotime('+8 days')),
            'Attending sister wedding ceremony in hometown.',
            'Pending'
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Fail silently during auto-seed so page still renders any explicit error cleanly
    }
}

ensureDemoSeeded($pdo);
