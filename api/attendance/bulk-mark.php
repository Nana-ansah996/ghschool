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

// Only admin and teachers can mark bulk attendance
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
$class_id = intval($input['class_id'] ?? 0);
$date = trim($input['date'] ?? '');
$attendance_records = $input['attendance'] ?? [];

if ($class_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid class ID is required']);
    exit;
}

if (empty($date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Date is required']);
    exit;
}

if (!is_array($attendance_records) || empty($attendance_records)) {
    http_response_code(400);
    echo json_encode(['error' => 'Attendance records array is required']);
    exit;
}

try {
    $conn = getDBConnection();
    $conn->begin_transaction();
    
    $success_count = 0;
    $failed_count = 0;
    $errors = [];
    
    foreach ($attendance_records as $record) {
        $student_id = intval($record['student_id'] ?? 0);
        $status = trim($record['status'] ?? '');
        $remarks = trim($record['remarks'] ?? '');
        
        if ($student_id <= 0 || !in_array($status, ['present', 'absent', 'late', 'excused'])) {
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
        
        // Check if attendance already exists
        $stmt = $conn->prepare("SELECT id FROM attendance WHERE student_id = ? AND date = ?");
        $stmt->bind_param("is", $student_id, $date);
        $stmt->execute();
        $existing = $stmt->get_result();
        
        if ($existing->num_rows > 0) {
            // Update existing
            $attendance_id = $existing->fetch_assoc()['id'];
            $stmt = $conn->prepare("UPDATE attendance SET class_id = ?, status = ?, remarks = ?, recorded_by = ? WHERE id = ?");
            $stmt->bind_param("issii", $class_id, $status, $remarks, $_SESSION['user_id'], $attendance_id);
        } else {
            // Insert new
            $stmt = $conn->prepare("INSERT INTO attendance (student_id, class_id, date, status, remarks, recorded_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssi", $student_id, $class_id, $date, $status, $remarks, $_SESSION['user_id']);
        }
        
        if ($stmt->execute()) {
            $success_count++;
        } else {
            $failed_count++;
            $errors[] = "Failed to process student ID: $student_id";
        }
    }
    
    $conn->commit();
    
    // Log activity
    log_activity($conn, $_SESSION['user_id'], 'BULK_ATTENDANCE', "Marked bulk attendance for class ID $class_id on $date: $success_count successful");
    
    echo json_encode([
        'success' => true,
        'message' => 'Bulk attendance processed',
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
