<?php
/**
 * Parent Login API Endpoint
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
$phoneInput = trim($input['phone'] ?? '');

if ($admissionNumber === '' || $phoneInput === '') {
    jsonResponse(false, 'Admission number and phone number are required');
}

$loginIdentifier = 'parent:' . $admissionNumber;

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
    jsonResponse(false, 'Invalid admission number or phone number');
}

$student = $result->fetch_assoc();
$stmt->close();

if (!empty($student['status']) && $student['status'] !== 'active') {
    jsonResponse(false, 'Student account is not active');
}

function normalizePhoneNumber($phone) {
    $digits = preg_replace('/\D+/', '', $phone ?? '');
    if (strpos($digits, '233') === 0 && strlen($digits) === 12) {
        $digits = '0' . substr($digits, 3);
    }
    return $digits;
}

$normalizedInput = normalizePhoneNumber($phoneInput);

$guardianStmt = $db->prepare("SELECT id, full_name, relationship, phone, alt_phone, is_primary FROM guardians WHERE student_id = ? ORDER BY is_primary DESC, id ASC");
$guardianStmt->bind_param('i', $student['id']);
$guardianStmt->execute();
$guardianResult = $guardianStmt->get_result();

$matchedGuardian = null;
while ($guardian = $guardianResult->fetch_assoc()) {
    $guardianPhone = normalizePhoneNumber($guardian['phone']);
    $guardianAltPhone = normalizePhoneNumber($guardian['alt_phone'] ?? '');
    if ($normalizedInput !== '' && ($normalizedInput === $guardianPhone || $normalizedInput === $guardianAltPhone)) {
        $matchedGuardian = $guardian;
        break;
    }
}
$guardianStmt->close();

if ($matchedGuardian === null) {
    recordFailedLogin($db, $loginIdentifier);
    jsonResponse(false, 'Invalid admission number or phone number');
}

clearFailedLogins($db, $loginIdentifier);

if (loginParent($matchedGuardian, $student)) {
    jsonResponse(true, 'Login successful', [
        'student' => [
            'id' => $student['id'],
            'admission_number' => $student['admission_number'],
            'full_name' => trim($student['first_name'] . ' ' . $student['last_name'])
        ],
        'guardian' => [
            'id' => $matchedGuardian['id'],
            'full_name' => $matchedGuardian['full_name'],
            'relationship' => $matchedGuardian['relationship']
        ],
        'redirect' => '/ghschool/pages/student-portal.php'
    ]);
}

jsonResponse(false, 'An error occurred during login');
