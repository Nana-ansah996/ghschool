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

// Only admin can assign subjects to classes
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
$class_id = intval($input['class_id'] ?? 0);
$subject_id = intval($input['subject_id'] ?? 0);

if ($class_id <= 0 || $subject_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid class ID and subject ID are required']);
    exit;
}

try {
    $conn = getDBConnection();
    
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
    
    // Check if assignment already exists
    $stmt = $conn->prepare("SELECT id FROM class_subjects WHERE class_id = ? AND subject_id = ?");
    $stmt->bind_param("ii", $class_id, $subject_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Subject already assigned to this class']);
        exit;
    }
    
    // Create assignment
    $stmt = $conn->prepare("INSERT INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $class_id, $subject_id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'ASSIGN_SUBJECT', "Assigned subject '$subject_name' to class '$class_name'");
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Subject assigned to class successfully'
        ]);
    } else {
        throw new Exception('Failed to assign subject');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
