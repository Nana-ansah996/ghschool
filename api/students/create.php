<?php
/**
 * Students API - Create new student
 * POST /api/students/create.php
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

// Validate required fields
$required = ['first_name', 'last_name', 'dob', 'gender', 'class_id'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        jsonResponse(false, "Field '$field' is required");
    }
}

// Sanitize input
$firstName = sanitize($input['first_name']);
$lastName = sanitize($input['last_name']);
$otherNames = sanitize($input['other_names'] ?? '');
$dob = sanitize($input['dob']);
$gender = sanitize($input['gender']);
$address = sanitize($input['address'] ?? '');
$classId = intval($input['class_id']);
$admissionDate = !empty($input['admission_date']) ? sanitize($input['admission_date']) : date('Y-m-d');

// Validate gender
if (!in_array($gender, ['male', 'female'])) {
    jsonResponse(false, 'Invalid gender value');
}

// Validate class exists
$classCheck = $db->prepare("SELECT id FROM classes WHERE id = ?");
$classCheck->bind_param('i', $classId);
$classCheck->execute();
if ($classCheck->get_result()->num_rows === 0) {
    jsonResponse(false, 'Invalid class selected');
}

// Generate admission number
$admissionNumber = generateAdmissionNumber($db);

// Insert student
$sql = "INSERT INTO students (admission_number, first_name, last_name, other_names, dob, gender, address, class_id, admission_date) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $db->prepare($sql);
$stmt->bind_param('ssssssis', $admissionNumber, $firstName, $lastName, $otherNames, $dob, $gender, $address, $classId, $admissionDate);

if ($stmt->execute()) {
    $studentId = $stmt->insert_id;
    
    // Log activity
    logActivity($db, getCurrentUserId(), 'STUDENT_CREATED', "New student admitted: $firstName $lastName ($admissionNumber)");
    
    // Handle guardian info if provided
    if (!empty($input['guardian_name']) && !empty($input['guardian_phone'])) {
        $guardianSql = "INSERT INTO guardians (student_id, full_name, relationship, phone, alt_phone, email, address, occupation, is_primary) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, TRUE)";
        $guardianStmt = $db->prepare($guardianSql);
        $gName = sanitize($input['guardian_name']);
        $gRelation = sanitize($input['guardian_relationship'] ?? 'Parent');
        $gPhone = sanitize($input['guardian_phone']);
        $gAltPhone = sanitize($input['guardian_alt_phone'] ?? '');
        $gEmail = sanitize($input['guardian_email'] ?? '');
        $gAddress = sanitize($input['guardian_address'] ?? '');
        $gOccupation = sanitize($input['guardian_occupation'] ?? '');
        
        $guardianStmt->bind_param('isssssss', $studentId, $gName, $gRelation, $gPhone, $gAltPhone, $gEmail, $gAddress, $gOccupation);
        $guardianStmt->execute();
    }
    
    jsonResponse(true, 'Student admitted successfully', [
        'student_id' => $studentId,
        'admission_number' => $admissionNumber
    ]);
} else {
    jsonResponse(false, 'Failed to admit student: ' . $stmt->error);
}
