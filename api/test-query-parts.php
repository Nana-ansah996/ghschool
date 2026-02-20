<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

require_once '../config/database.php';
require_once '../includes/functions.php';

$db = getDBConnection();
$admissionDateCol = getStudentAdmissionDateColumn($db);

echo "Testing the problematic query...\n\n";

$start_date = '2026-01-01';
$end_date = '2026-01-31';

// Test each subquery individually
echo "1. Active students: ";
$result = $db->query("SELECT COUNT(*) as cnt FROM students WHERE status = 'active'");
echo $result ? $result->fetch_assoc()['cnt'] . " ✓\n" : "ERROR: " . $db->error . "\n";

echo "2. Active teachers: ";
$result = $db->query("SELECT COUNT(*) as cnt FROM teachers WHERE status = 'active'");
echo $result ? $result->fetch_assoc()['cnt'] . " ✓\n" : "ERROR: " . $db->error . "\n";

echo "3. Active classes: ";
$result = $db->query("SELECT COUNT(*) as cnt FROM classes WHERE status = 'active'");
echo $result ? $result->fetch_assoc()['cnt'] . " ✓\n" : "ERROR: " . $db->error . "\n";

echo "\n4. Testing full query WITHOUT prepare:\n";
$full_query = "SELECT 
    (SELECT COUNT(*) FROM students WHERE status = 'active') as active_students,
    (SELECT COUNT(*) FROM teachers WHERE status = 'active') as active_teachers,
    (SELECT COUNT(*) FROM classes WHERE status = 'active') as active_classes,
    (SELECT COUNT(*) FROM students WHERE DATE({$admissionDateCol}) BETWEEN '$start_date' AND '$end_date') as new_students,
    (SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE payment_date BETWEEN '$start_date' AND '$end_date') as recent_payments";

$result = $db->query($full_query);
if ($result) {
    echo "✓ Query successful\n";
    $data = $result->fetch_assoc();
    print_r($data);
} else {
    echo "✗ ERROR: " . $db->error . "\n";
}

echo "\n\n5. Testing WITH prepare:\n";
$stmt_query = "SELECT 
    (SELECT COUNT(*) FROM students WHERE status = 'active') as active_students,
    (SELECT COUNT(*) FROM teachers WHERE status = 'active') as active_teachers,
    (SELECT COUNT(*) FROM classes WHERE status = 'active') as active_classes,
    (SELECT COUNT(*) FROM students WHERE DATE({$admissionDateCol}) BETWEEN ? AND ?) as new_students,
    (SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE payment_date BETWEEN ? AND ?) as recent_payments";

$stmt = $db->prepare($stmt_query);
if (!$stmt) {
    echo "✗ Prepare failed: " . $db->error . "\n";
} else {
    echo "✓ Prepare successful\n";
    $stmt->bind_param('ssss', $start_date, $end_date, $start_date, $end_date);
    if ($stmt->execute()) {
        echo "✓ Execute successful\n";
        $result = $stmt->get_result()->fetch_assoc();
        print_r($result);
    } else {
        echo "✗ Execute failed: " . $stmt->error . "\n";
    }
}
