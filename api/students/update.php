<?php
/**
 * Students API - Update student
 * POST /api/students/update.php
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Require login
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized');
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

// Validate student ID
$studentId = isset($input['id']) ? intval($input['id']) : 0;
if ($studentId <= 0) {
    jsonResponse(false, 'Invalid student ID');
}

// Check if student exists
$checkStmt = $db->prepare("SELECT id, admission_number FROM students WHERE id = ?");
$checkStmt->bind_param('i', $studentId);
$checkStmt->execute();
$existing = $checkStmt->get_result()->fetch_assoc();

if (!$existing) {
    jsonResponse(false, 'Student not found');
}

// Build update query dynamically
$updateFields = [];
$params = [];
$types = '';

$allowedFields = [
    'first_name' => 's',
    'last_name' => 's',
    'other_names' => 's',
    'dob' => 's',
    'gender' => 's',
    'address' => 's',
    'class_id' => 'i',
    'status' => 's',
    'photo' => 's'
];

foreach ($allowedFields as $field => $type) {
    if (isset($input[$field])) {
        $updateFields[] = "$field = ?";
        $params[] = $type === 'i' ? intval($input[$field]) : sanitize($input[$field]);
        $types .= $type;
    }
}

if (empty($updateFields)) {
    jsonResponse(false, 'No fields to update');
}

// Validate gender if being updated
if (isset($input['gender']) && !in_array($input['gender'], ['male', 'female'])) {
    jsonResponse(false, 'Invalid gender value');
}

// Validate status if being updated
if (isset($input['status']) && !in_array($input['status'], ['active', 'graduated', 'withdrawn'])) {
    jsonResponse(false, 'Invalid status value');
}

// Validate class if being updated
if (isset($input['class_id'])) {
    $classCheck = $db->prepare("SELECT id FROM classes WHERE id = ?");
    $classId = intval($input['class_id']);
    $classCheck->bind_param('i', $classId);
    $classCheck->execute();
    if ($classCheck->get_result()->num_rows === 0) {
        jsonResponse(false, 'Invalid class selected');
    }
}

// Add student ID to params
$params[] = $studentId;
$types .= 'i';

// Execute update
$sql = "UPDATE students SET " . implode(', ', $updateFields) . " WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    // Log activity
    logActivity($db, getCurrentUserId(), 'STUDENT_UPDATED', "Student updated: {$existing['admission_number']}");
    
    jsonResponse(true, 'Student updated successfully', [
        'student_id' => $studentId
    ]);
} else {
    jsonResponse(false, 'Failed to update student: ' . $stmt->error);
}
