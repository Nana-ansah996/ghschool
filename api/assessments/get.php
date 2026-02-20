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
    echo json_encode(['error' => 'Valid assessment ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get assessment details
    $stmt = $conn->prepare("
        SELECT 
            a.id,
            a.student_id,
            a.subject_id,
            a.class_id,
            a.term_id,
            a.class_score,
            a.exam_score,
            a.total_score,
            a.grade,
            a.remarks,
            a.created_at,
            a.updated_at,
            s.admission_number,
            s.first_name,
            s.last_name,
            sub.name as subject_name,
            sub.code as subject_code,
            c.name as class_name,
            t.name as term_name,
            u.full_name as recorded_by_name
        FROM assessments a
        JOIN students s ON a.student_id = s.id
        JOIN subjects sub ON a.subject_id = sub.id
        JOIN classes c ON a.class_id = c.id
        JOIN terms t ON a.term_id = t.id
        LEFT JOIN users u ON a.recorded_by = u.id
        WHERE a.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Assessment not found']);
        exit;
    }
    
    $assessment = $result->fetch_assoc();
    echo json_encode($assessment);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
