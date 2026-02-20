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

// Only admin and teachers can create assessments
if (!in_array($_SESSION['role'], ['admin', 'teacher'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin or teacher access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate input
$student_id = intval($input['student_id'] ?? 0);
$subject_id = intval($input['subject_id'] ?? 0);
$class_id = intval($input['class_id'] ?? 0);
$term_id = intval($input['term_id'] ?? 0);
$class_score = floatval($input['class_score'] ?? 0);
$exam_score = floatval($input['exam_score'] ?? 0);
$remarks = trim($input['remarks'] ?? '');

if ($student_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid student ID is required']);
    exit;
}

if ($subject_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid subject ID is required']);
    exit;
}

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
    
    // Check if student exists and belongs to the class
    $stmt = $conn->prepare("SELECT first_name, last_name FROM students WHERE id = ? AND class_id = ? AND status = 'active'");
    $stmt->bind_param("ii", $student_id, $class_id);
    $stmt->execute();
    $student_result = $stmt->get_result();
    if ($student_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Student not found in specified class']);
        exit;
    }
    $student = $student_result->fetch_assoc();
    $student_name = $student['first_name'] . ' ' . $student['last_name'];
    
    // Check if subject exists
    $stmt = $conn->prepare("SELECT name FROM subjects WHERE id = ?");
    $stmt->bind_param("i", $subject_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Subject not found']);
        exit;
    }
    $subject_name = $stmt->get_result()->fetch_assoc()['name'];
    
    // Check if term exists
    $stmt = $conn->prepare("SELECT name FROM terms WHERE id = ?");
    $stmt->bind_param("i", $term_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Term not found']);
        exit;
    }
    
    // Calculate total score and grade
    $total_score = $class_score + $exam_score;
    $grade = calculate_grade($total_score);
    
    // Check if assessment already exists
    $stmt = $conn->prepare("SELECT id FROM assessments WHERE student_id = ? AND subject_id = ? AND term_id = ?");
    $stmt->bind_param("iii", $student_id, $subject_id, $term_id);
    $stmt->execute();
    $existing = $stmt->get_result();
    
    if ($existing->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Assessment already exists for this student, subject, and term']);
        exit;
    }
    
    // Insert new assessment
    $stmt = $conn->prepare("INSERT INTO assessments (student_id, subject_id, class_id, term_id, class_score, exam_score, total_score, grade, remarks, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiidddssi", $student_id, $subject_id, $class_id, $term_id, $class_score, $exam_score, $total_score, $grade, $remarks, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $assessment_id = $conn->insert_id;
        
        log_activity($conn, $_SESSION['user_id'], 'CREATE_ASSESSMENT', "Created assessment for $student_name - Subject: $subject_name, Total: $total_score");
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Assessment created successfully',
            'assessment_id' => $assessment_id,
            'total_score' => $total_score,
            'grade' => $grade
        ]);
    } else {
        throw new Exception('Failed to create assessment');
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
