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

// Only admin can update subjects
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
$code = trim($input['code'] ?? '');
$description = trim($input['description'] ?? '');

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid subject ID is required']);
    exit;
}

if (empty($name)) {
    http_response_code(400);
    echo json_encode(['error' => 'Subject name is required']);
    exit;
}

if (empty($code)) {
    http_response_code(400);
    echo json_encode(['error' => 'Subject code is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if subject exists
    $stmt = $conn->prepare("SELECT id FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Subject not found']);
        exit;
    }
    
    // Check if name or code already exists for another subject
    $stmt = $conn->prepare("SELECT id FROM subjects WHERE (name = ? OR code = ?) AND id != ?");
    $stmt->bind_param("ssi", $name, $code, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Subject name or code already exists']);
        exit;
    }
    
    // Update subject
    $stmt = $conn->prepare("UPDATE subjects SET name = ?, code = ?, description = ? WHERE id = ?");
    $stmt->bind_param("sssi", $name, $code, $description, $id);
    
    if ($stmt->execute()) {
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'UPDATE_SUBJECT', "Updated subject: $name ($code) - ID: $id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Subject updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update subject');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
