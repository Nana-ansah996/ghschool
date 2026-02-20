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
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

if ($class_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid class ID is required']);
    exit;
}

if (empty($start_date) || empty($end_date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Start date and end date are required']);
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
    
    // Get attendance summary for each student
    $stmt = $conn->prepare("
        SELECT 
            s.id as student_id,
            s.admission_number,
            s.first_name,
            s.last_name,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_count,
            COUNT(CASE WHEN a.status = 'excused' THEN 1 END) as excused_count,
            COUNT(a.id) as total_days,
            ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(a.id)) * 100, 2) as attendance_percentage
        FROM students s
        LEFT JOIN attendance a ON s.id = a.student_id 
            AND a.date BETWEEN ? AND ?
        WHERE s.class_id = ? AND s.status = 'active'
        GROUP BY s.id
        ORDER BY s.first_name, s.last_name
    ");
    $stmt->bind_param("ssi", $start_date, $end_date, $class_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $students = $result->fetch_all(MYSQLI_ASSOC);
    
    // Get overall class statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT s.id) as total_students,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as total_present,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as total_absent,
            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as total_late,
            COUNT(CASE WHEN a.status = 'excused' THEN 1 END) as total_excused,
            COUNT(a.id) as total_records,
            ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(a.id)) * 100, 2) as overall_percentage
        FROM students s
        LEFT JOIN attendance a ON s.id = a.student_id 
            AND a.date BETWEEN ? AND ?
        WHERE s.class_id = ? AND s.status = 'active'
    ");
    $stmt->bind_param("ssi", $start_date, $end_date, $class_id);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'class_id' => $class_id,
        'class_name' => $class_name,
        'start_date' => $start_date,
        'end_date' => $end_date,
        'statistics' => $stats,
        'students' => $students
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
