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
    $stmt = $conn->prepare("
        SELECT 
            t.name,
            ay.name as academic_year
        FROM terms t
        JOIN academic_years ay ON t.academic_year_id = ay.id
        WHERE t.id = ?
    ");
    $stmt->bind_param("i", $term_id);
    $stmt->execute();
    $term_result = $stmt->get_result();
    if ($term_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Term not found']);
        exit;
    }
    $term = $term_result->fetch_assoc();
    
    // Get assessment summary for each student
    $stmt = $conn->prepare("
        SELECT 
            s.id as student_id,
            s.admission_number,
            s.first_name,
            s.last_name,
            COUNT(a.id) as subjects_assessed,
            SUM(a.total_score) as total_score,
            ROUND(AVG(a.total_score), 2) as average_score,
            COUNT(CASE WHEN a.grade = 'A' THEN 1 END) as a_count,
            COUNT(CASE WHEN a.grade = 'B' THEN 1 END) as b_count,
            COUNT(CASE WHEN a.grade = 'C' THEN 1 END) as c_count,
            COUNT(CASE WHEN a.grade = 'D' THEN 1 END) as d_count,
            COUNT(CASE WHEN a.grade = 'E' THEN 1 END) as e_count,
            COUNT(CASE WHEN a.grade = 'F' THEN 1 END) as f_count
        FROM students s
        LEFT JOIN assessments a ON s.id = a.student_id AND a.term_id = ?
        WHERE s.class_id = ? AND s.status = 'active'
        GROUP BY s.id
        ORDER BY average_score DESC, s.first_name, s.last_name
    ");
    $stmt->bind_param("ii", $term_id, $class_id);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Add position/rank to each student
    $position = 1;
    foreach ($students as &$student) {
        $student['position'] = $student['subjects_assessed'] > 0 ? $position++ : null;
        $student['overall_grade'] = $student['average_score'] > 0 ? calculate_grade($student['average_score']) : 'N/A';
    }
    
    // Get overall class statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT s.id) as total_students,
            COUNT(DISTINCT a.id) as total_assessments,
            ROUND(AVG(a.total_score), 2) as class_average,
            MAX(a.total_score) as highest_score,
            MIN(a.total_score) as lowest_score
        FROM students s
        LEFT JOIN assessments a ON s.id = a.student_id AND a.term_id = ?
        WHERE s.class_id = ? AND s.status = 'active'
    ");
    $stmt->bind_param("ii", $term_id, $class_id);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'class_id' => $class_id,
        'class_name' => $class_name,
        'term' => $term,
        'statistics' => $stats,
        'students' => $students
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

function calculate_grade($score) {
    if ($score >= 80) return 'A';
    if ($score >= 70) return 'B';
    if ($score >= 60) return 'C';
    if ($score >= 50) return 'D';
    if ($score >= 40) return 'E';
    return 'F';
}
