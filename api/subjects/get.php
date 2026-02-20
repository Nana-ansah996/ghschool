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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid subject ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get subject details with assigned classes
    $stmt = $conn->prepare("
        SELECT 
            s.id,
            s.name,
            s.code,
            s.description,
            GROUP_CONCAT(DISTINCT c.name SEPARATOR ', ') as assigned_classes
        FROM subjects s
        LEFT JOIN class_subjects cs ON s.id = cs.subject_id
        LEFT JOIN classes c ON cs.class_id = c.id
        WHERE s.id = ?
        GROUP BY s.id
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Subject not found']);
        exit;
    }
    
    $subject = $result->fetch_assoc();
    echo json_encode($subject);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
