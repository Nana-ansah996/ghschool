<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test 1: Session
session_start();
$sessionData = [
    'session_id' => session_id(),
    'is_logged_in' => isset($_SESSION['user_id']),
    'user_id' => $_SESSION['user_id'] ?? null,
    'role' => $_SESSION['role'] ?? null,
    'username' => $_SESSION['username'] ?? null
];

// Test 2: Database connection
try {
    require_once '../config/database.php';
    $dbConnection = [
        'connected' => $db->ping(),
        'db_name' => DB_NAME,
        'error' => $db->connect_error
    ];
    
    // Test 3: Count tables
    $tables = [];
    $result = $db->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    // Test 4: Count records
    $counts = [
        'students' => $db->query("SELECT COUNT(*) as cnt FROM students")->fetch_assoc()['cnt'] ?? 0,
        'teachers' => $db->query("SELECT COUNT(*) as cnt FROM teachers")->fetch_assoc()['cnt'] ?? 0,
        'classes' => $db->query("SELECT COUNT(*) as cnt FROM classes")->fetch_assoc()['cnt'] ?? 0,
        'attendance' => $db->query("SELECT COUNT(*) as cnt FROM attendance")->fetch_assoc()['cnt'] ?? 0
    ];
    
} catch (Exception $e) {
    $dbConnection = [
        'connected' => false,
        'error' => $e->getMessage()
    ];
    $tables = [];
    $counts = [];
}

echo json_encode([
    'session' => $sessionData,
    'database' => $dbConnection,
    'tables' => $tables,
    'record_counts' => $counts,
    'php_version' => phpversion(),
    'timestamp' => date('Y-m-d H:i:s')
], JSON_PRETTY_PRINT);
