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
    echo json_encode(['error' => 'Valid class ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get class details with student count
    $stmt = $conn->prepare("
        SELECT 
            c.id,
            c.name,
            c.description,
            c.capacity,
            COUNT(DISTINCT s.id) as student_count,
            GROUP_CONCAT(DISTINCT CONCAT(sub.name, ' (', sub.code, ')') SEPARATOR ', ') as subjects
        FROM classes c
        LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
        LEFT JOIN class_subjects cs ON c.id = cs.class_id
        LEFT JOIN subjects sub ON cs.subject_id = sub.id
        WHERE c.id = ?
        GROUP BY c.id
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Class not found']);
        exit;
    }
    
    $class = $result->fetch_assoc();
    echo json_encode($class);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
