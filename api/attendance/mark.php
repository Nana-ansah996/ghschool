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

// Only admin and teachers can mark attendance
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
$class_id = intval($input['class_id'] ?? 0);
$date = trim($input['date'] ?? '');
$status = trim($input['status'] ?? '');
$remarks = trim($input['remarks'] ?? '');

if ($student_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid student ID is required']);
    exit;
}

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

if (!in_array($status, ['present', 'absent', 'late', 'excused'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid status value']);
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
    
    // Check if attendance already exists for this student on this date
    $stmt = $conn->prepare("SELECT id FROM attendance WHERE student_id = ? AND date = ?");
    $stmt->bind_param("is", $student_id, $date);
    $stmt->execute();
    $existing = $stmt->get_result();
    
    if ($existing->num_rows > 0) {
        // Update existing attendance
        $attendance_id = $existing->fetch_assoc()['id'];
        $stmt = $conn->prepare("UPDATE attendance SET class_id = ?, status = ?, remarks = ?, recorded_by = ? WHERE id = ?");
        $stmt->bind_param("issii", $class_id, $status, $remarks, $_SESSION['user_id'], $attendance_id);
        
        if ($stmt->execute()) {
            log_activity($conn, $_SESSION['user_id'], 'UPDATE_ATTENDANCE', "Updated attendance for $student_name on $date: $status");
            
            echo json_encode([
                'success' => true,
                'message' => 'Attendance updated successfully',
                'attendance_id' => $attendance_id
            ]);
        } else {
            throw new Exception('Failed to update attendance');
        }
    } else {
        // Insert new attendance
        $stmt = $conn->prepare("INSERT INTO attendance (student_id, class_id, date, status, remarks, recorded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssi", $student_id, $class_id, $date, $status, $remarks, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $attendance_id = $conn->insert_id;
            
            log_activity($conn, $_SESSION['user_id'], 'MARK_ATTENDANCE', "Marked attendance for $student_name on $date: $status");
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Attendance marked successfully',
                'attendance_id' => $attendance_id
            ]);
        } else {
            throw new Exception('Failed to mark attendance');
        }
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
