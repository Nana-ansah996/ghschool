<?php
/**
 * Students API - Delete student
 * POST /api/students/delete.php
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Require login and admin role
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized');
}

if (!isAdmin()) {
    jsonResponse(false, 'Only administrators can delete students');
}

// Only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method');
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);
if (empty($input)) {
    $input = $_POST;
}

$studentId = isset($input['id']) ? intval($input['id']) : 0;

if ($studentId <= 0) {
    jsonResponse(false, 'Invalid student ID');
}

// Get student info before deletion
$checkStmt = $db->prepare("SELECT admission_number, first_name, last_name FROM students WHERE id = ?");
$checkStmt->bind_param('i', $studentId);
$checkStmt->execute();
$student = $checkStmt->get_result()->fetch_assoc();

if (!$student) {
    jsonResponse(false, 'Student not found');
}

// Delete student (cascades to guardians due to FK constraint)
$stmt = $db->prepare("DELETE FROM students WHERE id = ?");
$stmt->bind_param('i', $studentId);

if ($stmt->execute()) {
    // Log activity
    $studentName = $student['first_name'] . ' ' . $student['last_name'];
    logActivity($db, getCurrentUserId(), 'STUDENT_DELETED', "Student deleted: $studentName ({$student['admission_number']})");
    
    jsonResponse(true, 'Student deleted successfully');
} else {
    jsonResponse(false, 'Failed to delete student: ' . $stmt->error);
}
