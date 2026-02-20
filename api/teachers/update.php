<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

// Check authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Only admin can update teachers
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate input
$id = intval($input['id'] ?? 0);
$staff_id = trim($input['staff_id'] ?? '');
$first_name = trim($input['first_name'] ?? '');
$last_name = trim($input['last_name'] ?? '');
$phone = trim($input['phone'] ?? '');
$email = trim($input['email'] ?? '');
$qualification = trim($input['qualification'] ?? '');
$hire_date = trim($input['hire_date'] ?? '');
$status = trim($input['status'] ?? 'active');

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid teacher ID is required']);
    exit;
}

if (empty($staff_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Staff ID is required']);
    exit;
}

if (empty($first_name) || empty($last_name)) {
    http_response_code(400);
    echo json_encode(['error' => 'First name and last name are required']);
    exit;
}

if (!in_array($status, ['active', 'inactive'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid status value']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if teacher exists
    $stmt = $conn->prepare("SELECT id FROM teachers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Teacher not found']);
        exit;
    }
    
    // Check if staff_id already exists for another teacher
    $stmt = $conn->prepare("SELECT id FROM teachers WHERE staff_id = ? AND id != ?");
    $stmt->bind_param("si", $staff_id, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Staff ID already exists']);
        exit;
    }
    
    // Update teacher
    $stmt = $conn->prepare("UPDATE teachers SET staff_id = ?, first_name = ?, last_name = ?, phone = ?, email = ?, qualification = ?, hire_date = ?, status = ? WHERE id = ?");
    $stmt->bind_param("ssssssssi", $staff_id, $first_name, $last_name, $phone, $email, $qualification, $hire_date, $status, $id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'UPDATE_TEACHER', "Updated teacher: $first_name $last_name (ID: $id)");
        
        echo json_encode([
            'success' => true,
            'message' => 'Teacher updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update teacher');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
