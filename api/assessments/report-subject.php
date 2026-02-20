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
$subject_id = intval($_GET['subject_id'] ?? 0);
$class_id = intval($_GET['class_id'] ?? 0);
$term_id = intval($_GET['term_id'] ?? 0);

if ($subject_id <= 0 || $class_id <= 0 || $term_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid subject ID, class ID, and term ID are required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get subject details
    $stmt = $conn->prepare("SELECT name, code FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    $subject_result = $stmt->get_result();
    if ($subject_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Subject not found']);
        exit;
    }
    $subject = $subject_result->fetch_assoc();
    
    // Get class name
    $stmt = $conn->prepare("SELECT name FROM classes WHERE id = ?");
    $stmt->bind_param("i", $class_id);
    $stmt->execute();
    $class_name = $stmt->get_result()->fetch_assoc()['name'];
    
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
    $term = $stmt->get_result()->fetch_assoc();
    
    // Get all assessments for this subject
    $stmt = $conn->prepare("
        SELECT 
            a.id,
            a.class_score,
            a.exam_score,
            a.total_score,
            a.grade,
            a.remarks,
            s.admission_number,
            s.first_name,
            s.last_name
        FROM assessments a
        JOIN students s ON a.student_id = s.id
        WHERE a.subject_id = ? AND a.class_id = ? AND a.term_id = ?
        ORDER BY a.total_score DESC, s.first_name, s.last_name
    ");
    $stmt->bind_param("iii", $subject_id, $class_id, $term_id);
    $stmt->execute();
    $assessments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Add position to each assessment
    $position = 1;
    foreach ($assessments as &$assessment) {
        $assessment['position'] = $position++;
    }
    
    // Calculate statistics
    $total_students = count($assessments);
    $grades = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0, 'F' => 0];
    $total_score = 0;
    
    foreach ($assessments as $assessment) {
        $total_score += $assessment['total_score'];
        if (isset($grades[$assessment['grade']])) {
            $grades[$assessment['grade']]++;
        }
    }
    
    $stats = [
        'total_students_assessed' => $total_students,
        'average_score' => $total_students > 0 ? round($total_score / $total_students, 2) : 0,
        'highest_score' => $total_students > 0 ? $assessments[0]['total_score'] : 0,
        'lowest_score' => $total_students > 0 ? end($assessments)['total_score'] : 0,
        'grade_distribution' => $grades
    ];
    
    echo json_encode([
        'subject' => $subject,
        'class_name' => $class_name,
        'term' => $term,
        'statistics' => $stats,
        'assessments' => $assessments
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
