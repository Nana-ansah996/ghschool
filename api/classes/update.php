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

// Only admin can update classes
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
$name = trim($input['name'] ?? '');
$description = trim($input['description'] ?? '');
$capacity = intval($input['capacity'] ?? 40);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid class ID is required']);
    exit;
}

if (empty($name)) {
    http_response_code(400);
    echo json_encode(['error' => 'Class name is required']);
    exit;
}

if ($capacity < 1 || $capacity > 200) {
    http_response_code(400);
    echo json_encode(['error' => 'Capacity must be between 1 and 200']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if class exists
    $stmt = $conn->prepare("SELECT id FROM classes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Class not found']);
        exit;
    }
    
    // Check if name already exists for another class
    $stmt = $conn->prepare("SELECT id FROM classes WHERE name = ? AND id != ?");
    $stmt->bind_param("si", $name, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Class name already exists']);
        exit;
    }
    
    // Update class
    $stmt = $conn->prepare("UPDATE classes SET name = ?, description = ?, capacity = ? WHERE id = ?");
    $stmt->bind_param("ssii", $name, $description, $capacity, $id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'UPDATE_CLASS', "Updated class: $name (ID: $id)");
        
        echo json_encode([
            'success' => true,
            'message' => 'Class updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update class');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
