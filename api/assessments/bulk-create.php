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

// Only admin and teachers can create bulk assessments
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
$subject_id = intval($input['subject_id'] ?? 0);
$class_id = intval($input['class_id'] ?? 0);
$term_id = intval($input['term_id'] ?? 0);
$assessment_records = $input['assessments'] ?? [];

if ($subject_id <= 0 || $class_id <= 0 || $term_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid subject ID, class ID, and term ID are required']);
    exit;
}

if (!is_array($assessment_records) || empty($assessment_records)) {
    http_response_code(400);
    echo json_encode(['error' => 'Assessment records array is required']);
    exit;
}

try {
    $conn = getDBConnection();
    $conn->begin_transaction();
    
    $success_count = 0;
    $failed_count = 0;
    $errors = [];
    
    foreach ($assessment_records as $record) {
        $student_id = intval($record['student_id'] ?? 0);
        $class_score = floatval($record['class_score'] ?? 0);
        $exam_score = floatval($record['exam_score'] ?? 0);
        $remarks = trim($record['remarks'] ?? '');
        
        if ($student_id <= 0 || $class_score < 0 || $class_score > 30 || $exam_score < 0 || $exam_score > 70) {
            $failed_count++;
            $errors[] = "Invalid data for student ID: $student_id";
            continue;
        }
        
        // Check if student exists and belongs to the class
        $stmt = $conn->prepare("SELECT id FROM students WHERE id = ? AND class_id = ? AND status = 'active'");
        $stmt->bind_param("ii", $student_id, $class_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $failed_count++;
            $errors[] = "Student ID $student_id not found in class";
            continue;
        }
        
        // Calculate total and grade
        $total_score = $class_score + $exam_score;
        $grade = calculate_grade($total_score);
        
        // Check if assessment already exists
        $stmt = $conn->prepare("SELECT id FROM assessments WHERE student_id = ? AND subject_id = ? AND term_id = ?");
        $stmt->bind_param("iii", $student_id, $subject_id, $term_id);
        $stmt->execute();
        $existing = $stmt->get_result();
        
        if ($existing->num_rows > 0) {
            // Update existing
            $assessment_id = $existing->fetch_assoc()['id'];
            $stmt = $conn->prepare("UPDATE assessments SET class_score = ?, exam_score = ?, total_score = ?, grade = ?, remarks = ? WHERE id = ?");
            $stmt->bind_param("dddssi", $class_score, $exam_score, $total_score, $grade, $remarks, $assessment_id);
        } else {
            // Insert new
            $stmt = $conn->prepare("INSERT INTO assessments (student_id, subject_id, class_id, term_id, class_score, exam_score, total_score, grade, remarks, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiidddssi", $student_id, $subject_id, $class_id, $term_id, $class_score, $exam_score, $total_score, $grade, $remarks, $_SESSION['user_id']);
        }
        
        if ($stmt->execute()) {
            $success_count++;
        } else {
            $failed_count++;
            $errors[] = "Failed to process student ID: $student_id";
        }
    }
    
    $conn->commit();
    
    log_activity($conn, $_SESSION['user_id'], 'BULK_ASSESSMENT', "Created/updated bulk assessments for subject ID $subject_id, term ID $term_id: $success_count successful");
    
    echo json_encode([
        'success' => true,
        'message' => 'Bulk assessments processed',
        'success_count' => $success_count,
        'failed_count' => $failed_count,
        'errors' => $errors
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $conn->rollback();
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
