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

// Only admin can delete subjects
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
    echo json_encode(['error' => 'Valid subject ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if subject exists
    $stmt = $conn->prepare("SELECT name, code FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Subject not found']);
        exit;
    }
    
    $subject = $result->fetch_assoc();
    $subject_name = $subject['name'];
    $subject_code = $subject['code'];
    
    // Check if subject is assigned to any classes
    $stmt = $conn->prepare("SELECT COUNT(*) as assignment_count FROM class_subjects WHERE subject_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $count_result = $stmt->get_result()->fetch_assoc();
    
    if ($count_result['assignment_count'] > 0) {
        http_response_code(409);
        echo json_encode([
            'error' => 'Cannot delete subject assigned to classes',
            'assignment_count' => $count_result['assignment_count']
        ]);
        exit;
    }
    
    // Delete subject (cascade will handle related records)
    $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'DELETE_SUBJECT', "Deleted subject: $subject_name ($subject_code) - ID: $id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Subject deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete subject');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
