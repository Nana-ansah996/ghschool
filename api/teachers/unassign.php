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

// Only admin can unassign teachers
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$assignment_id = intval($input['assignment_id'] ?? 0);

if ($assignment_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid assignment ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    $assignmentTable = getTeacherAssignmentTable($conn);
    
    // Get assignment details before deletion
    $stmt = $conn->prepare("
        SELECT 
            ts.id,
            t.first_name,
            t.last_name,
            c.name as class_name,
            s.name as subject_name
        FROM {$assignmentTable} ts
        JOIN teachers t ON ts.teacher_id = t.id
        JOIN classes c ON ts.class_id = c.id
        JOIN subjects s ON ts.subject_id = s.id
        WHERE ts.id = ?
    ");
    $stmt->bind_param("i", $assignment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Assignment not found']);
        exit;
    }
    
    $assignment = $result->fetch_assoc();
    $teacher_name = $assignment['first_name'] . ' ' . $assignment['last_name'];
    $class_name = $assignment['class_name'];
    $subject_name = $assignment['subject_name'];
    
    // Delete assignment
    $stmt = $conn->prepare("DELETE FROM {$assignmentTable} WHERE id = ?");
    $stmt->bind_param("i", $assignment_id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'UNASSIGN_TEACHER', "Unassigned teacher '$teacher_name' from '$subject_name' in class '$class_name'");
        
        echo json_encode([
            'success' => true,
            'message' => 'Teacher unassigned successfully'
        ]);
    } else {
        throw new Exception('Failed to unassign teacher');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
