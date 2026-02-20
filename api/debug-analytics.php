<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

require_once '../config/database.php';
require_once '../includes/functions.php';

echo "Database connection test:\n";
echo "Connected: " . ($db->ping() ? "Yes" : "No") . "\n\n";

$admissionDateCol = getStudentAdmissionDateColumn($db);
$admissionNumberCol = getStudentAdmissionNumberColumn($db);

echo "Testing students table:\n";
$result = $db->query("SELECT COUNT(*) as cnt FROM students WHERE status = 'active'");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Active students: " . $row['cnt'] . "\n";
} else {
    echo "ERROR: " . $db->error . "\n";
}

echo "\nTesting {$admissionDateCol} column:\n";
$result = $db->query("SELECT COUNT(*) FROM students WHERE DATE({$admissionDateCol}) BETWEEN '2026-01-01' AND '2026-12-31'");
if ($result) {
    $row = $result->fetch_assoc();
    echo "New students: " . $row['COUNT(*)'] . "\n";
} else {
    echo "ERROR: " . $db->error . "\n";
}

echo "\nTesting attendance query:\n";
$query = "SELECT 
    DATE(date) as attendance_date,
    COUNT(*) as total_marked,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
    ROUND(SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as attendance_rate
    FROM attendance
    WHERE date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(date)
    ORDER BY date DESC";
$result = $db->query($query);
if ($result) {
    echo "Query successful. Rows: " . $result->num_rows . "\n";
} else {
    echo "ERROR: " . $db->error . "\n";
}

echo "\nTesting recent payments query:\n";
$query = "SELECT 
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
$result = $db->query($query);
if ($result) {
    echo "Query successful. Rows: " . $result->num_rows . "\n";
} else {
    echo "ERROR: " . $db->error . "\n";
}

echo "\nAll tests completed.\n";
