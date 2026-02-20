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

// Only admin can delete teachers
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
$id = intval($input['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid teacher ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if teacher exists
    $stmt = $conn->prepare("SELECT first_name, last_name, staff_id FROM teachers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Teacher not found']);
        exit;
    }
    
    $teacher = $result->fetch_assoc();
    $teacher_name = $teacher['first_name'] . ' ' . $teacher['last_name'];
    $staff_id = $teacher['staff_id'];
    
    // Delete teacher (cascade will handle related records)
    $stmt = $conn->prepare("DELETE FROM teachers WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'DELETE_TEACHER', "Deleted teacher: $teacher_name (Staff ID: $staff_id)");
        
        echo json_encode([
            'success' => true,
            'message' => 'Teacher deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete teacher');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
