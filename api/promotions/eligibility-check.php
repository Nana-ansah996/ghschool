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
$min_average = floatval($_GET['min_average'] ?? 40);

if ($class_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid class ID is required']);
    exit;
}

if ($term_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid term ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get class details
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
    
    // Get term details
    $stmt = $conn->prepare("SELECT name FROM terms WHERE id = ?");
    $stmt->bind_param("i", $term_id);
    $stmt->execute();
    $term_result = $stmt->get_result();
    if ($term_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Term not found']);
        exit;
    }
    $term_name = $term_result->fetch_assoc()['name'];
    
    // Get students with their academic performance
    $stmt = $conn->prepare("
        SELECT 
            s.id as student_id,
            s.admission_number,
            s.first_name,
            s.last_name,
            COUNT(a.id) as subjects_assessed,
            ROUND(AVG(a.total_score), 2) as average_score,
            CASE 
                WHEN AVG(a.total_score) >= ? THEN 'eligible'
                ELSE 'not_eligible'
            END as promotion_status,
            COUNT(CASE WHEN a.grade = 'F' THEN 1 END) as failed_subjects
        FROM students s
        LEFT JOIN assessments a ON s.id = a.student_id AND a.term_id = ? AND a.class_id = ?
        WHERE s.class_id = ? AND s.status = 'active'
        GROUP BY s.id
        ORDER BY average_score DESC, s.first_name, s.last_name
    ");
    $stmt->bind_param("diii", $min_average, $term_id, $class_id, $class_id);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Count eligible and not eligible
    $eligible_count = 0;
    $not_eligible_count = 0;
    $no_assessment_count = 0;
    
    foreach ($students as &$student) {
        if ($student['subjects_assessed'] == 0) {
            $student['promotion_status'] = 'no_assessment';
            $no_assessment_count++;
        } elseif ($student['promotion_status'] === 'eligible') {
            $eligible_count++;
        } else {
            $not_eligible_count++;
        }
    }
    
    echo json_encode([
        'class_id' => $class_id,
        'class_name' => $class_name,
        'term_id' => $term_id,
        'term_name' => $term_name,
        'criteria' => [
            'minimum_average' => $min_average
        ],
        'summary' => [
            'total_students' => count($students),
            'eligible' => $eligible_count,
            'not_eligible' => $not_eligible_count,
            'no_assessment' => $no_assessment_count
        ],
        'students' => $students
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
