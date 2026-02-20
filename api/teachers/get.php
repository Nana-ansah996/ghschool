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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid teacher ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    $assignmentTable = getTeacherAssignmentTable($conn);
    
    // Get teacher details with assigned subjects and classes
    $stmt = $conn->prepare("
        SELECT 
            t.id,
            t.user_id,
            t.staff_id,
            t.first_name,
            t.last_name,
            t.phone,
            t.email,
            t.qualification,
            t.hire_date,
            t.status,
            u.username,
            u.email as user_email
        FROM teachers t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Teacher not found']);
        exit;
    }
    
    $teacher = $result->fetch_assoc();
    
    // Get assigned subjects and classes
    $stmt = $conn->prepare("
        SELECT 
            ts.id as assignment_id,
            c.id as class_id,
            c.name as class_name,
            s.id as subject_id,
            s.name as subject_name,
            s.code as subject_code
        FROM {$assignmentTable} ts
        JOIN classes c ON ts.class_id = c.id
        JOIN subjects s ON ts.subject_id = s.id
        WHERE ts.teacher_id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $teacher['assignments'] = $assignments;
    
    echo json_encode($teacher);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
