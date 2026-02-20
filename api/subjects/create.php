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

// Only admin can create subjects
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
$code = trim($input['code'] ?? '');
$description = trim($input['description'] ?? '');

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
    
    // Check if subject name or code already exists
    $stmt = $conn->prepare("SELECT id FROM subjects WHERE name = ? OR code = ?");
    $stmt->bind_param("ss", $name, $code);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Subject name or code already exists']);
        exit;
    }
    
    // Insert new subject
    $stmt = $conn->prepare("INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $code, $description);
    
    if ($stmt->execute()) {
        $subject_id = $conn->insert_id;
        
        // Log activity
        log_activity($conn, $_SESSION['user_id'], 'CREATE_SUBJECT', "Created subject: $name ($code)");
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Subject created successfully',
            'subject_id' => $subject_id
        ]);
    } else {
        throw new Exception('Failed to create subject');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
