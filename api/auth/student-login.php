<?php
/**
 * Student Login API Endpoint
 * School Management System
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method');
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

// If JSON parsing failed, try form data
if (empty($input)) {
    $input = $_POST;
}

$admissionNumber = strtoupper(trim($input['admission_number'] ?? ''));
$dobInput = trim($input['dob'] ?? '');

if ($admissionNumber === '' || $dobInput === '') {
    jsonResponse(false, 'Admission number and date of birth are required');
}

$loginIdentifier = 'student:' . $admissionNumber;

// Check if account is locked
if (isAccountLocked($db, $loginIdentifier)) {
    jsonResponse(false, 'Account is temporarily locked. Please try again later.');
}

$admissionColumn = getStudentAdmissionNumberColumn($db);
$stmt = $db->prepare("SELECT id, {$admissionColumn} as admission_number, first_name, last_name, dob, class_id, status FROM students WHERE {$admissionColumn} = ? LIMIT 1");
$stmt->bind_param('s', $admissionNumber);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    recordFailedLogin($db, $loginIdentifier);
    jsonResponse(false, 'Invalid admission number or date of birth');
}

$student = $result->fetch_assoc();
$stmt->close();

if (!empty($student['status']) && $student['status'] !== 'active') {
    jsonResponse(false, 'Student account is not active');
}

$dobTimestamp = strtotime($dobInput);
if ($dobTimestamp === false) {
    jsonResponse(false, 'Invalid date of birth format');
}
$dobNormalized = date('Y-m-d', $dobTimestamp);

if ($dobNormalized !== $student['dob']) {
    recordFailedLogin($db, $loginIdentifier);
    jsonResponse(false, 'Invalid admission number or date of birth');
}

clearFailedLogins($db, $loginIdentifier);

if (loginStudent($student)) {
    jsonResponse(true, 'Login successful', [
        'student' => [
            'id' => $student['id'],
            'admission_number' => $student['admission_number'],
            'full_name' => trim($student['first_name'] . ' ' . $student['last_name'])
        ],
        'redirect' => '/ghschool/pages/student-portal.php'
    ]);
}

jsonResponse(false, 'An error occurred during login');
