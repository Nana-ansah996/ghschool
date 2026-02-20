<?php
/**
 * Students API - Get single student
 * GET /api/students/get.php?id=X
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Require login
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized');
}

$studentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($studentId <= 0) {
    jsonResponse(false, 'Invalid student ID');
}

// Get student details
$sql = "SELECT s.*, c.name as class_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        WHERE s.id = ?";

$stmt = $db->prepare($sql);
$stmt->bind_param('i', $studentId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    jsonResponse(false, 'Student not found');
}

$student = $result->fetch_assoc();

// Get guardians
$guardianSql = "SELECT * FROM guardians WHERE student_id = ? ORDER BY is_primary DESC";
$guardianStmt = $db->prepare($guardianSql);
$guardianStmt->bind_param('i', $studentId);
$guardianStmt->execute();
$guardianResult = $guardianStmt->get_result();

$guardians = [];
while ($guardian = $guardianResult->fetch_assoc()) {
    $guardians[] = $guardian;
}

// Get fee summary
$feeSql = "SELECT 
    COALESCE(SUM(fp.amount_paid), 0) as total_paid,
    (SELECT COALESCE(SUM(fc.amount), 0) FROM fee_categories fc WHERE fc.academic_year_id = (SELECT id FROM academic_years WHERE is_current = TRUE)) as total_fees
    FROM fee_payments fp 
    WHERE fp.student_id = ?";
$feeStmt = $db->prepare($feeSql);
$feeStmt->bind_param('i', $studentId);
$feeStmt->execute();
$feeResult = $feeStmt->get_result()->fetch_assoc();

// Get attendance summary (current term)
$attendanceSql = "SELECT 
    COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days,
    COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_days,
    COUNT(*) as total_days
    FROM attendance 
    WHERE student_id = ?";
$attendanceStmt = $db->prepare($attendanceSql);
$attendanceStmt->bind_param('i', $studentId);
$attendanceStmt->execute();
$attendanceResult = $attendanceStmt->get_result()->fetch_assoc();

$studentData = [
    'id' => $student['id'],
    'admission_number' => $student['admission_number'],
    'first_name' => $student['first_name'],
    'last_name' => $student['last_name'],
    'other_names' => $student['other_names'],
    'full_name' => trim($student['first_name'] . ' ' . ($student['other_names'] ?? '') . ' ' . $student['last_name']),
    'dob' => $student['dob'],
    'age' => floor((time() - strtotime($student['dob'])) / 31556926),
    'gender' => $student['gender'],
    'address' => $student['address'],
    'class_id' => $student['class_id'],
    'class_name' => $student['class_name'],
    'status' => $student['status'],
    'photo' => $student['photo'],
    'admission_date' => $student['admission_date'],
    'created_at' => $student['created_at'],
    'guardians' => $guardians,
    'fees' => [
        'total_fees' => floatval($feeResult['total_fees']),
        'total_paid' => floatval($feeResult['total_paid']),
        'balance' => floatval($feeResult['total_fees']) - floatval($feeResult['total_paid'])
    ],
    'attendance' => [
        'present' => intval($attendanceResult['present_days']),
        'absent' => intval($attendanceResult['absent_days']),
        'total' => intval($attendanceResult['total_days']),
        'percentage' => $attendanceResult['total_days'] > 0 
            ? round(($attendanceResult['present_days'] / $attendanceResult['total_days']) * 100, 1) 
            : 0
    ]
];

jsonResponse(true, 'Student retrieved successfully', $studentData);
