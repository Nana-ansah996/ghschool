<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

echo "=== COMPREHENSIVE API DIAGNOSTICS ===\n\n";

// Test 1: Session & Auth
echo "1. SESSION TEST:\n";
session_start();
echo "Session ID: " . session_id() . "\n";
echo "Logged in: " . (isset($_SESSION['user_id']) ? 'Yes' : 'No') . "\n";
echo "User ID: " . ($_SESSION['user_id'] ?? 'null') . "\n";
echo "Role: " . ($_SESSION['role'] ?? 'null') . "\n";
echo "Username: " . ($_SESSION['username'] ?? 'null') . "\n\n";

// Test 2: Database Connection
echo "2. DATABASE CONNECTION TEST:\n";
try {
    require_once '../config/database.php';
    require_once '../includes/functions.php';
    echo "✓ Config loaded\n";
    echo "✓ Connected: " . ($db->ping() ? "Yes" : "No") . "\n";
    echo "  DB Name: " . DB_NAME . "\n";
    echo "  Host: " . DB_HOST . "\n\n";
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test 3: Table Structure
echo "3. STUDENTS TABLE STRUCTURE:\n";
$result = $db->query("DESCRIBE students");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "  " . str_pad($row['Field'], 20) . " " . $row['Type'] . "\n";
    }
} else {
    echo "✗ ERROR: " . $db->error . "\n";
}
echo "\n";

// Test 4: Sample Queries
echo "4. QUERY TESTS:\n";

$admissionDateCol = getStudentAdmissionDateColumn($db);
$admissionNumberCol = getStudentAdmissionNumberColumn($db);

echo "  a) Count active students: ";
$result = $db->query("SELECT COUNT(*) as cnt FROM students WHERE status = 'active'");
if ($result) {
    $row = $result->fetch_assoc();
    echo $row['cnt'] . " ✓\n";
} else {
    echo "✗ ERROR: " . $db->error . "\n";
}

echo "  b) Count active teachers: ";
$result = $db->query("SELECT COUNT(*) as cnt FROM teachers WHERE status = 'active'");
if ($result) {
    $row = $result->fetch_assoc();
    echo $row['cnt'] . " ✓\n";
} else {
    echo "✗ ERROR: " . $db->error . "\n";
}

echo "  c) New students (date range): ";
$result = $db->query("SELECT COUNT(*) as cnt FROM students WHERE DATE({$admissionDateCol}) BETWEEN '2026-01-01' AND '2026-12-31'");
if ($result) {
    $row = $result->fetch_assoc();
    echo $row['cnt'] . " ✓\n";
} else {
    echo "✗ ERROR: " . $db->error . "\n";
}

echo "  d) Recent payments sum: ";
$result = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM fee_payments WHERE payment_date BETWEEN '2026-01-01' AND '2026-12-31'");
if ($result) {
    $row = $result->fetch_assoc();
    echo $row['total'] . " ✓\n";
} else {
    echo "✗ ERROR: " . $db->error . "\n";
}

echo "\n5. ANALYTICS.PHP FULL QUERY TEST:\n";
$start_date = date('Y-m-01');
$end_date = date('Y-m-t');

$stats_query = "SELECT 
    (SELECT COUNT(*) FROM students WHERE status = 'active') as active_students,
    (SELECT COUNT(*) FROM teachers WHERE status = 'active') as active_teachers,
    (SELECT COUNT(*) FROM classes WHERE status = 'active') as active_classes,
    (SELECT COUNT(*) FROM students WHERE DATE({$admissionDateCol}) BETWEEN ? AND ?) as new_students,
    (SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE payment_date BETWEEN ? AND ?) as recent_payments";

$stmt = $db->prepare($stats_query);
if (!$stmt) {
    echo "✗ Prepare failed: " . $db->error . "\n";
} else {
    echo "✓ Query prepared\n";
    $stmt->bind_param('ssss', $start_date, $end_date, $start_date, $end_date);
    if (!$stmt->execute()) {
        echo "✗ Execute failed: " . $stmt->error . "\n";
    } else {
        echo "✓ Query executed\n";
        $statistics = $stmt->get_result()->fetch_assoc();
        echo "  Results:\n";
        foreach ($statistics as $key => $value) {
            echo "    " . str_pad($key, 20) . ": " . $value . "\n";
        }
    }
}

echo "\n6. ATTENDANCE TREND QUERY TEST:\n";
$attendance_query = "SELECT 
    DATE(date) as attendance_date,
    COUNT(*) as total_marked,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
    ROUND(SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as attendance_rate
    FROM attendance
    WHERE date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(date)
    ORDER BY date DESC";

$result = $db->query($attendance_query);
if (!$result) {
    echo "✗ ERROR: " . $db->error . "\n";
} else {
    echo "✓ Query successful. Rows: " . $result->num_rows . "\n";
}

echo "\n7. RECENT PAYMENTS QUERY TEST:\n";
$payments_query = "SELECT 
    fp.id,
    CONCAT(s.first_name, ' ', s.last_name) as student_name,
    s.{$admissionNumberCol} as admission_number,
    fp.amount as amount_paid,
    fp.fee_type,
    fp.payment_date,
    fp.payment_method
    FROM fee_payments fp
    JOIN students s ON fp.student_id = s.id
    ORDER BY fp.payment_date DESC
    LIMIT 10";

$result = $db->query($payments_query);
if (!$result) {
    echo "✗ ERROR: " . $db->error . "\n";
} else {
    echo "✓ Query successful. Rows: " . $result->num_rows . "\n";
}

echo "\n8. DEFAULTERS REPORT QUERY TEST:\n";
$defaulters_query = "SELECT 
    s.id as student_id,
    s.{$admissionNumberCol} as admission_number,
    s.first_name,
    s.last_name,
    CONCAT(s.first_name, ' ', s.last_name) as name,
    c.name as class_name,
    COALESCE(SUM(fp.amount), 0) as total_paid
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN fee_payments fp ON s.id = fp.student_id
    WHERE s.status = 'active'
    GROUP BY s.id
    LIMIT 5";

$result = $db->query($defaulters_query);
if (!$result) {
    echo "✗ ERROR: " . $db->error . "\n";
} else {
    echo "✓ Query successful. Rows: " . $result->num_rows . "\n";
}

echo "\n9. FINANCIAL SUMMARY QUERY TEST:\n";
$financial_query = "SELECT 
    fp.fee_type,
    COUNT(*) as transaction_count,
    SUM(fp.amount) as total_amount
    FROM fee_payments fp
    JOIN students s ON fp.student_id = s.id
    WHERE fp.payment_date BETWEEN ? AND ?
    GROUP BY fp.fee_type";

$stmt = $db->prepare($financial_query);
if (!$stmt) {
    echo "✗ Prepare failed: " . $db->error . "\n";
} else {
    $stmt->bind_param('ss', $start_date, $end_date);
    if (!$stmt->execute()) {
        echo "✗ Execute failed: " . $stmt->error . "\n";
    } else {
        $result = $stmt->get_result();
        echo "✓ Query successful. Rows: " . $result->num_rows . "\n";
    }
}

echo "\n=== ALL TESTS COMPLETED ===\n";
echo "\nIf you see this message, the diagnostic completed.\n";
echo "Check for ✗ ERROR messages above to identify the issue.\n";
