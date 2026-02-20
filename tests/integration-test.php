<?php
/**
 * Integration Test Script
 * School Management System
 * Tests all modules and their integration
 */

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$results = [];
$allPassed = true;

// Test 1: Database Connection
try {
    $db = getDBConnection();
    if ($db->ping()) {
        $results['database'] = ['status' => 'PASS', 'message' => 'Database connection successful'];
    } else {
        $results['database'] = ['status' => 'FAIL', 'message' => 'Database ping failed'];
        $allPassed = false;
    }
} catch (Exception $e) {
    $results['database'] = ['status' => 'FAIL', 'message' => 'Database error: ' . $e->getMessage()];
    $allPassed = false;
}

// Test 2: Required Tables Exist
$requiredTables = [
    'users', 'students', 'classes', 'subjects', 'teachers', 
    'attendance', 'assessments', 'fee_payments', 'promotions'
];

$missingTables = [];
foreach ($requiredTables as $table) {
    $result = $db->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows === 0) {
        $missingTables[] = $table;
    }
}

// Teacher assignment table can be named either way
$assignmentTableResult = $db->query("SHOW TABLES LIKE 'teacher_class_subject'");
$assignmentAltResult = $db->query("SHOW TABLES LIKE 'teacher_subjects'");
if (
    (!$assignmentTableResult || $assignmentTableResult->num_rows === 0) &&
    (!$assignmentAltResult || $assignmentAltResult->num_rows === 0)
) {
    $missingTables[] = 'teacher_class_subject_or_teacher_subjects';
}

if (empty($missingTables)) {
    $results['tables'] = ['status' => 'PASS', 'message' => 'All required tables exist'];
} else {
    $results['tables'] = ['status' => 'FAIL', 'message' => 'Missing tables: ' . implode(', ', $missingTables)];
    $allPassed = false;
}

// Test 3: API Endpoints Accessibility
$endpoints = [
    'students' => '/api/students/list.php',
    'classes' => '/api/classes/list.php',
    'teachers' => '/api/teachers/list.php',
    'subjects' => '/api/subjects/list.php',
    'attendance' => '/api/attendance/list.php',
    'assessments' => '/api/assessments/list.php',
    'fees' => '/api/fees/list-payments.php',
    'promotions' => '/api/promotions/student-history.php',
    'reports_comprehensive' => '/api/reports/comprehensive-report.php',
    'reports_financial' => '/api/reports/financial-summary.php',
    'reports_academic' => '/api/reports/academic-summary.php',
    'dashboard' => '/api/dashboard/analytics.php'
];

$endpointTests = [];
foreach ($endpoints as $name => $path) {
    $fullPath = dirname(__DIR__) . $path;
    if (file_exists($fullPath)) {
        $endpointTests[$name] = 'EXISTS';
    } else {
        $endpointTests[$name] = 'MISSING';
        $allPassed = false;
    }
}

$results['api_endpoints'] = [
    'status' => $allPassed ? 'PASS' : 'FAIL',
    'message' => 'API endpoint check completed',
    'details' => $endpointTests
];

// Test 4: Auth Functions
$authTests = [];
$authTests['isLoggedIn'] = function_exists('isLoggedIn') ? 'EXISTS' : 'MISSING';
$authTests['checkAuth'] = function_exists('checkAuth') ? 'EXISTS' : 'MISSING';
$authTests['hasRole'] = function_exists('hasRole') ? 'EXISTS' : 'MISSING';
$authTests['authenticateUser'] = function_exists('authenticateUser') ? 'EXISTS' : 'MISSING';
$authTests['generateCSRFToken'] = function_exists('generateCSRFToken') ? 'EXISTS' : 'MISSING';

$authPassed = !in_array('MISSING', $authTests);
$results['auth_functions'] = [
    'status' => $authPassed ? 'PASS' : 'FAIL',
    'message' => 'Authentication functions check',
    'details' => $authTests
];

if (!$authPassed) {
    $allPassed = false;
}

// Test 5: Utility Functions
$utilityTests = [];
$utilityTests['formatCurrency'] = function_exists('formatCurrency') ? 'EXISTS' : 'MISSING';
$utilityTests['formatDate'] = function_exists('formatDate') ? 'EXISTS' : 'MISSING';
$utilityTests['calculateAge'] = function_exists('calculateAge') ? 'EXISTS' : 'MISSING';
$utilityTests['generateStudentId'] = function_exists('generateStudentId') ? 'EXISTS' : 'MISSING';
$utilityTests['getCurrentAcademicYear'] = function_exists('getCurrentAcademicYear') ? 'EXISTS' : 'MISSING';
$utilityTests['calculateGrade'] = function_exists('calculateGrade') ? 'EXISTS' : 'MISSING';

$utilityPassed = !in_array('MISSING', $utilityTests);
$results['utility_functions'] = [
    'status' => $utilityPassed ? 'PASS' : 'FAIL',
    'message' => 'Utility functions check',
    'details' => $utilityTests
];

if (!$utilityPassed) {
    $allPassed = false;
}

// Test 6: Database Helper Functions
$dbTests = [];
$dbTests['sanitizeInput'] = function_exists('sanitizeInput') ? 'EXISTS' : 'MISSING';
$dbTests['validateEmail'] = function_exists('validateEmail') ? 'EXISTS' : 'MISSING';
$dbTests['validatePhone'] = function_exists('validatePhone') ? 'EXISTS' : 'MISSING';
$dbTests['generateReference'] = function_exists('generateReference') ? 'EXISTS' : 'MISSING';

$dbPassed = !in_array('MISSING', $dbTests);
$results['database_helpers'] = [
    'status' => $dbPassed ? 'PASS' : 'FAIL',
    'message' => 'Database helper functions check',
    'details' => $dbTests
];

if (!$dbPassed) {
    $allPassed = false;
}

// Test 7: Data Integrity - Sample Queries
try {
    // Check if there are any students
    $studentCount = $db->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
    
    // Check if there are any classes
    $classCount = $db->query("SELECT COUNT(*) as count FROM classes")->fetch_assoc()['count'];
    
    // Check if there are any teachers
    $teacherCount = $db->query("SELECT COUNT(*) as count FROM teachers")->fetch_assoc()['count'];
    
    $results['data_check'] = [
        'status' => 'PASS',
        'message' => 'Data integrity check completed',
        'counts' => [
            'students' => $studentCount,
            'classes' => $classCount,
            'teachers' => $teacherCount
        ]
    ];
} catch (Exception $e) {
    $results['data_check'] = ['status' => 'FAIL', 'message' => 'Data check error: ' . $e->getMessage()];
    $allPassed = false;
}

// Test 8: Foreign Key Relationships
try {
    // Test student-class relationship
    $orphanedStudents = $db->query("SELECT COUNT(*) as count FROM students s 
                                     LEFT JOIN classes c ON s.class_id = c.id 
                                     WHERE s.class_id IS NOT NULL AND c.id IS NULL")->fetch_assoc()['count'];
    
    $relationshipIssues = [];
    if ($orphanedStudents > 0) {
        $relationshipIssues[] = "Found $orphanedStudents students with invalid class references";
    }
    
    if (empty($relationshipIssues)) {
        $results['relationships'] = ['status' => 'PASS', 'message' => 'Foreign key relationships are valid'];
    } else {
        $results['relationships'] = [
            'status' => 'WARNING',
            'message' => 'Some relationship issues found',
            'issues' => $relationshipIssues
        ];
    }
} catch (Exception $e) {
    $results['relationships'] = ['status' => 'FAIL', 'message' => 'Relationship check error: ' . $e->getMessage()];
}

// Test 9: Page Files Exist
$pages = [
    'login' => '/pages/login.php',
    'dashboard' => '/pages/dashboard.php',
    'students' => '/pages/students.php',
    'classes' => '/pages/classes.php',
    'reports' => '/pages/reports.php'
];

$pageTests = [];
foreach ($pages as $name => $path) {
    $fullPath = dirname(__DIR__) . $path;
    if (file_exists($fullPath)) {
        $pageTests[$name] = 'EXISTS';
    } else {
        $pageTests[$name] = 'MISSING';
        $allPassed = false;
    }
}

$results['pages'] = [
    'status' => $allPassed ? 'PASS' : 'FAIL',
    'message' => 'Page files check',
    'details' => $pageTests
];

// Test 10: Security Features
$securityTests = [];
$securityTests['session_started'] = session_status() === PHP_SESSION_ACTIVE ? 'ACTIVE' : 'INACTIVE';
$securityTests['csrf_protection'] = function_exists('generateCSRFToken') ? 'AVAILABLE' : 'MISSING';
$securityTests['password_hashing'] = function_exists('password_hash') ? 'AVAILABLE' : 'MISSING';
$securityTests['input_sanitization'] = function_exists('sanitizeInput') ? 'AVAILABLE' : 'MISSING';

$securityPassed = !in_array('MISSING', $securityTests) && !in_array('INACTIVE', $securityTests);
$results['security'] = [
    'status' => $securityPassed ? 'PASS' : 'WARNING',
    'message' => 'Security features check',
    'details' => $securityTests
];

// Final Summary
$passCount = 0;
$failCount = 0;
$warningCount = 0;

foreach ($results as $test) {
    if ($test['status'] === 'PASS') {
        $passCount++;
    } elseif ($test['status'] === 'FAIL') {
        $failCount++;
    } elseif ($test['status'] === 'WARNING') {
        $warningCount++;
    }
}

$summary = [
    'overall_status' => $failCount === 0 ? 'PASS' : 'FAIL',
    'total_tests' => count($results),
    'passed' => $passCount,
    'failed' => $failCount,
    'warnings' => $warningCount,
    'timestamp' => date('Y-m-d H:i:s')
];

// Output results
echo json_encode([
    'summary' => $summary,
    'test_results' => $results
], JSON_PRETTY_PRINT);
