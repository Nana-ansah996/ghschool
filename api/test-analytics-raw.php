<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

echo "=== DIRECT ANALYTICS TEST ===\n\n";

// Start session
session_start();
echo "Session ID: " . session_id() . "\n";
echo "User ID: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
echo "Role: " . ($_SESSION['role'] ?? 'NOT SET') . "\n\n";

// Load dependencies
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

echo "Dependencies loaded\n\n";

// Test auth
try {
    checkAuth();
    echo "✓ Auth passed\n\n";
} catch (Exception $e) {
    echo "✗ Auth failed: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Check role
if ($_SESSION['role'] !== 'admin') {
    echo "✗ Not admin. Role: " . $_SESSION['role'] . "\n";
    exit(1);
}
echo "✓ Admin role confirmed\n\n";

// Test database
$db = getDBConnection();
echo "✓ Database connected\n\n";

// Test the exact query from analytics.php
$start_date = date('Y-m-01');
$end_date = date('Y-m-t');
$admissionDateCol = getStudentAdmissionDateColumn($db);

echo "Date range: $start_date to $end_date\n\n";

$stats_query = "SELECT 
    (SELECT COUNT(*) FROM students WHERE status = 'active') as active_students,
    (SELECT COUNT(*) FROM teachers WHERE status = 'active') as active_teachers,
    (SELECT COUNT(*) FROM classes WHERE status = 'active') as active_classes,
    (SELECT COUNT(*) FROM students WHERE DATE({$admissionDateCol}) BETWEEN ? AND ?) as new_students,
    (SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE payment_date BETWEEN ? AND ?) as recent_payments";

echo "Preparing query...\n";
$stmt = $db->prepare($stats_query);
if (!$stmt) {
    echo "✗ Prepare failed: " . $db->error . "\n";
    exit(1);
}
echo "✓ Query prepared\n\n";

echo "Binding parameters...\n";
$stmt->bind_param('ssss', $start_date, $end_date, $start_date, $end_date);
echo "✓ Parameters bound\n\n";

echo "Executing query...\n";
if (!$stmt->execute()) {
    echo "✗ Execute failed: " . $stmt->error . "\n";
    exit(1);
}
echo "✓ Query executed\n\n";

$statistics = $stmt->get_result()->fetch_assoc();
echo "RESULTS:\n";
print_r($statistics);

echo "\n\n=== SUCCESS ===\n";
