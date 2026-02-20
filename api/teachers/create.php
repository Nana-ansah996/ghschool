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

// Only admin can create teachers
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate input
$staff_id = trim($input['staff_id'] ?? '');
$first_name = trim($input['first_name'] ?? '');
$last_name = trim($input['last_name'] ?? '');
$phone = trim($input['phone'] ?? '');
$email = trim($input['email'] ?? '');
$qualification = trim($input['qualification'] ?? '');
$hire_date = trim($input['hire_date'] ?? '');
$user_id = !empty($input['user_id']) ? intval($input['user_id']) : null;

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

if (empty($hire_date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Hire date is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if staff_id already exists
    $stmt = $conn->prepare("SELECT id FROM teachers WHERE staff_id = ?");
    $stmt->bind_param("s", $staff_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Staff ID already exists']);
        exit;
    }
    
    // If user_id is provided, check if it exists and is a teacher role
    if ($user_id !== null) {
        $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            exit;
        }
        $user = $result->fetch_assoc();
        if ($user['role'] !== 'teacher') {
            http_response_code(400);
            echo json_encode(['error' => 'User must have teacher role']);
            exit;
        }
    }
    
    // Insert new teacher
    $stmt = $conn->prepare("INSERT INTO teachers (user_id, staff_id, first_name, last_name, phone, email, qualification, hire_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssss", $user_id, $staff_id, $first_name, $last_name, $phone, $email, $qualification, $hire_date);
    
    if ($stmt->execute()) {
        $teacher_id = $conn->insert_id;
        
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'CREATE_TEACHER', "Created teacher: $first_name $last_name (Staff ID: $staff_id)");
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Teacher created successfully',
            'teacher_id' => $teacher_id
        ]);
    } else {
        throw new Exception('Failed to create teacher');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
