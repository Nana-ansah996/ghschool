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
$student_id = intval($_GET['student_id'] ?? 0);
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

if ($student_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid student ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get student details
    $stmt = $conn->prepare("
        SELECT 
            s.id,
            s.admission_number,
            s.first_name,
            s.last_name,
            c.name as class_name
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.id = ?
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student_result = $stmt->get_result();
    if ($student_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Student not found']);
        exit;
    }
    $student = $student_result->fetch_assoc();
    
    // Build attendance query
    $query = "
        SELECT 
            a.id,
            a.date,
            a.status,
            a.remarks,
            c.name as class_name
        FROM attendance a
        JOIN classes c ON a.class_id = c.id
        WHERE a.student_id = ?
    ";
    
    $params = [$student_id];
    $types = 'i';
    
    if (!empty($start_date) && !empty($end_date)) {
        $query .= " AND a.date BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ss';
    }
    
    $query .= " ORDER BY a.date DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $attendance_records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get attendance statistics
    $stats_query = "
        SELECT 
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count,
            COUNT(CASE WHEN status = 'excused' THEN 1 END) as excused_count,
            COUNT(*) as total_days,
            ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / COUNT(*)) * 100, 2) as attendance_percentage
        FROM attendance
        WHERE student_id = ?
    ";
    
    $stats_params = [$student_id];
    $stats_types = 'i';
    
    if (!empty($start_date) && !empty($end_date)) {
        $stats_query .= " AND date BETWEEN ? AND ?";
        $stats_params[] = $start_date;
        $stats_params[] = $end_date;
        $stats_types .= 'ss';
    }
    
    $stmt = $conn->prepare($stats_query);
    $stmt->bind_param($stats_types, ...$stats_params);
    $stmt->execute();
    $statistics = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'student' => $student,
        'start_date' => $start_date ?: null,
        'end_date' => $end_date ?: null,
        'statistics' => $statistics,
        'attendance_records' => $attendance_records
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
