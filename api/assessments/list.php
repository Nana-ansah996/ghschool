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

// Get query parameters
$class_id = intval($_GET['class_id'] ?? 0);
$term_id = intval($_GET['term_id'] ?? 0);
$student_id = intval($_GET['student_id'] ?? 0);
$subject_id = intval($_GET['subject_id'] ?? 0);

try {
    $conn = getDBConnection();
    
    // Build query
    $query = "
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
        WHERE 1=1
    ";
    
    $params = [];
    $types = '';
    
    if ($class_id > 0) {
        $query .= " AND a.class_id = ?";
        $params[] = $class_id;
        $types .= 'i';
    }
    
    if ($term_id > 0) {
        $query .= " AND a.term_id = ?";
        $params[] = $term_id;
        $types .= 'i';
    }
    
    if ($student_id > 0) {
        $query .= " AND a.student_id = ?";
        $params[] = $student_id;
        $types .= 'i';
    }
    
    if ($subject_id > 0) {
        $query .= " AND a.subject_id = ?";
        $params[] = $subject_id;
        $types .= 'i';
    }
    
    $query .= " ORDER BY s.first_name, s.last_name, sub.name";
    
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $assessments = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode($assessments);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
