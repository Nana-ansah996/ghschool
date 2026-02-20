<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../includes/auth.php';

// Check authentication
checkAuth();

// Only admin can access comprehensive reports
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $academic_year = $_GET['academic_year'] ?? date('Y');
    $term = $_GET['term'] ?? null;
    
    try {
        $db = getDBConnection();
        
        // Get overall statistics
        $stats_query = "SELECT 
            (SELECT COUNT(*) FROM students WHERE status = 'active') as total_students,
            (SELECT COUNT(*) FROM teachers WHERE status = 'active') as total_teachers,
            (SELECT COUNT(*) FROM classes WHERE status = 'active') as total_classes,
            (SELECT COUNT(*) FROM subjects) as total_subjects";
        
        $stats = $db->query($stats_query)->fetch_assoc();
        
        // Get attendance summary
        $attendance_query = "SELECT 
            COUNT(*) as total_records,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
            ROUND(SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as attendance_rate
            FROM attendance 
            WHERE YEAR(date) = ?";
        
        $stmt = $db->prepare($attendance_query);
        $stmt->bind_param('i', $academic_year);
        $stmt->execute();
        $attendance_summary = $stmt->get_result()->fetch_assoc();
        
        // Get financial summary
        $financial_query = "SELECT 
            COALESCE(SUM(amount), 0) as total_collected,
            COUNT(DISTINCT student_id) as paying_students,
            COUNT(*) as total_transactions
            FROM fee_payments 
            WHERE YEAR(payment_date) = ?";
        
        $stmt = $db->prepare($financial_query);
        $stmt->bind_param('i', $academic_year);
        $stmt->execute();
        $financial_summary = $stmt->get_result()->fetch_assoc();
        
        // Get academic performance summary
        $performance_query = "SELECT 
            AVG(score) as average_score,
            MAX(score) as highest_score,
            MIN(score) as lowest_score,
            COUNT(DISTINCT student_id) as students_assessed
            FROM assessments 
            WHERE academic_year = ?";
        
        if ($term) {
            $performance_query .= " AND term = ?";
            $stmt = $db->prepare($performance_query);
            $stmt->bind_param('is', $academic_year, $term);
        } else {
            $stmt = $db->prepare($performance_query);
            $stmt->bind_param('i', $academic_year);
        }
        
        $stmt->execute();
        $performance_summary = $stmt->get_result()->fetch_assoc();
        
        // Get class-wise distribution
        $class_query = "SELECT 
            c.name as class_name,
            COUNT(s.id) as student_count,
            AVG(a.score) as average_score
            FROM classes c
            LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
            LEFT JOIN assessments a ON s.id = a.student_id AND a.academic_year = ?
            WHERE c.status = 'active'
            GROUP BY c.id, c.name
            ORDER BY c.name";
        
        $stmt = $db->prepare($class_query);
        $stmt->bind_param('i', $academic_year);
        $stmt->execute();
        $class_distribution = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        $response = [
            'academic_year' => $academic_year,
            'term' => $term,
            'statistics' => $stats,
            'attendance' => $attendance_summary,
            'financial' => $financial_summary,
            'performance' => $performance_summary,
            'class_distribution' => $class_distribution,
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to generate report', 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>
