<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Only admin can assign teachers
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
$teacher_id = intval($input['teacher_id'] ?? 0);
$class_id = intval($input['class_id'] ?? 0);
$subject_id = intval($input['subject_id'] ?? 0);

if ($teacher_id <= 0 || $class_id <= 0 || $subject_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid teacher ID, class ID, and subject ID are required']);
    exit;
}

try {
    $conn = getDBConnection();
    $assignmentTable = getTeacherAssignmentTable($conn);
    
    // Check if teacher exists
    $stmt = $conn->prepare("SELECT first_name, last_name FROM teachers WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $teacher_result = $stmt->get_result();
    if ($teacher_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Active teacher not found']);
        exit;
    }
    $teacher = $teacher_result->fetch_assoc();
    $teacher_name = $teacher['first_name'] . ' ' . $teacher['last_name'];
    
    // Check if class exists
    $stmt = $conn->prepare("SELECT name FROM classes WHERE id = ?");
    $stmt->bind_param("i", $class_id);
    $stmt->execute();
    $class_result = $stmt->get_result();
    if ($class_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Class not found']);
        exit;
    }
    $class_name = $class_result->fetch_assoc()['name'];
    
    // Check if subject exists
    $stmt = $conn->prepare("SELECT name FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    $subject_result = $stmt->get_result();
    if ($subject_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Subject not found']);
        exit;
    }
    $subject_name = $subject_result->fetch_assoc()['name'];
    
    // Check if subject is assigned to the class
    $stmt = $conn->prepare("SELECT id FROM class_subjects WHERE class_id = ? AND subject_id = ?");
    $stmt->bind_param("ii", $class_id, $subject_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Subject is not assigned to this class']);
        exit;
    }
    
    // Check if assignment already exists
    $stmt = $conn->prepare("SELECT id FROM {$assignmentTable} WHERE teacher_id = ? AND class_id = ? AND subject_id = ?");
    $stmt->bind_param("iii", $teacher_id, $class_id, $subject_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Teacher already assigned to this class-subject combination']);
        exit;
    }
    
    // Create assignment
    $stmt = $conn->prepare("INSERT INTO {$assignmentTable} (teacher_id, class_id, subject_id) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $teacher_id, $class_id, $subject_id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'ASSIGN_TEACHER', "Assigned teacher '$teacher_name' to teach '$subject_name' in class '$class_name'");
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Teacher assigned successfully'
        ]);
    } else {
        throw new Exception('Failed to assign teacher');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
