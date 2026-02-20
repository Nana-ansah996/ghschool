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

// Only admin and teachers can update assessments
if (!in_array($_SESSION['role'], ['admin', 'teacher'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin or teacher access required']);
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
$class_score = floatval($input['class_score'] ?? 0);
$exam_score = floatval($input['exam_score'] ?? 0);
$remarks = trim($input['remarks'] ?? '');

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid assessment ID is required']);
    exit;
}

if ($class_score < 0 || $class_score > 30) {
    http_response_code(400);
    echo json_encode(['error' => 'Class score must be between 0 and 30']);
    exit;
}

if ($exam_score < 0 || $exam_score > 70) {
    http_response_code(400);
    echo json_encode(['error' => 'Exam score must be between 0 and 70']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if assessment exists
    $stmt = $conn->prepare("
        SELECT 
            a.id,
            s.first_name,
            s.last_name,
            sub.name as subject_name
        FROM assessments a
        JOIN students s ON a.student_id = s.id
        JOIN subjects sub ON a.subject_id = sub.id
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
    $student_name = $assessment['first_name'] . ' ' . $assessment['last_name'];
    $subject_name = $assessment['subject_name'];
    
    // Calculate total score and grade
    $total_score = $class_score + $exam_score;
    $grade = calculate_grade($total_score);
    
    // Update assessment
    $stmt = $conn->prepare("UPDATE assessments SET class_score = ?, exam_score = ?, total_score = ?, grade = ?, remarks = ? WHERE id = ?");
    $stmt->bind_param("dddssi", $class_score, $exam_score, $total_score, $grade, $remarks, $id);
    
    if ($stmt->execute()) {
        log_activity($conn, $_SESSION['user_id'], 'UPDATE_ASSESSMENT', "Updated assessment for $student_name - Subject: $subject_name, Total: $total_score");
        
        echo json_encode([
            'success' => true,
            'message' => 'Assessment updated successfully',
            'total_score' => $total_score,
            'grade' => $grade
        ]);
    } else {
        throw new Exception('Failed to update assessment');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

// Helper function to calculate grade
function calculate_grade($score) {
    if ($score >= 80) return 'A';
    if ($score >= 70) return 'B';
    if ($score >= 60) return 'C';
    if ($score >= 50) return 'D';
    if ($score >= 40) return 'E';
    return 'F';
}
