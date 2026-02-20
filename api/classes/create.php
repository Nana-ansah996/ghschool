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

// Only admin can create classes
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
$name = trim($input['name'] ?? '');
$description = trim($input['description'] ?? '');
$capacity = intval($input['capacity'] ?? 40);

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
    
    // Check if class name already exists
    $stmt = $conn->prepare("SELECT id FROM classes WHERE name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Class name already exists']);
        exit;
    }
    
    // Insert new class
    $stmt = $conn->prepare("INSERT INTO classes (name, description, capacity) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $name, $description, $capacity);
    
    if ($stmt->execute()) {
        $class_id = $conn->insert_id;
        
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'CREATE_CLASS', "Created class: $name");
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Class created successfully',
            'class_id' => $class_id
        ]);
    } else {
        throw new Exception('Failed to create class');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
