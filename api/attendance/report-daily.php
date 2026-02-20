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
$date = trim($_GET['date'] ?? date('Y-m-d'));

try {
    $conn = getDBConnection();
    
    // Get overall attendance summary by class for the date
    $stmt = $conn->prepare("
        SELECT 
            c.id as class_id,
            c.name as class_name,
            COUNT(DISTINCT s.id) as total_students,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_count,
            COUNT(CASE WHEN a.status = 'excused' THEN 1 END) as excused_count,
            COUNT(DISTINCT s.id) - COUNT(a.id) as not_marked,
            ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / NULLIF(COUNT(a.id), 0)) * 100, 2) as attendance_percentage
        FROM classes c
        LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
        LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ?
        GROUP BY c.id
        ORDER BY c.name
    ");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $class_summary = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get overall statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT s.id) as total_students,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as total_present,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as total_absent,
            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as total_late,
            COUNT(CASE WHEN a.status = 'excused' THEN 1 END) as total_excused,
            COUNT(a.id) as total_marked,
            COUNT(DISTINCT s.id) - COUNT(a.id) as total_not_marked,
            ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / NULLIF(COUNT(a.id), 0)) * 100, 2) as overall_percentage
        FROM students s
        LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ?
        WHERE s.status = 'active'
    ");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $overall_stats = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'date' => $date,
        'overall_statistics' => $overall_stats,
        'class_summary' => $class_summary
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
