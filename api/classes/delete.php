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

// Only admin can delete classes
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
    echo json_encode(['error' => 'Valid class ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if class exists
    $stmt = $conn->prepare("SELECT name FROM classes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Class not found']);
        exit;
    }
    
    $class = $result->fetch_assoc();
    $class_name = $class['name'];
    
    // Check if class has students
    $stmt = $conn->prepare("SELECT COUNT(*) as student_count FROM students WHERE class_id = ? AND status = 'active'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $count_result = $stmt->get_result()->fetch_assoc();
    
    if ($count_result['student_count'] > 0) {
        http_response_code(409);
        echo json_encode([
            'error' => 'Cannot delete class with active students',
            'student_count' => $count_result['student_count']
        ]);
        exit;
    }
    
    // Delete class (cascade will handle related records)
    $stmt = $conn->prepare("DELETE FROM classes WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'DELETE_CLASS', "Deleted class: $class_name (ID: $id)");
        
        echo json_encode([
            'success' => true,
            'message' => 'Class deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete class');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
