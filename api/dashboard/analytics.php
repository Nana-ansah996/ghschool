<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

try {
    checkAuth();

    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Authentication error', 'message' => $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? date('Y-m-t');
    
    try {
        $db = getDBConnection();
        $admissionDateCol = getStudentAdmissionDateColumn($db);
        $admissionNumberCol = getStudentAdmissionNumberColumn($db);
        
        // Get dashboard statistics
        $stats_query = "SELECT 
            (SELECT COUNT(*) FROM students WHERE status = 'active') as active_students,
            (SELECT COUNT(*) FROM teachers WHERE status = 'active') as active_teachers,
            (SELECT COUNT(*) FROM classes WHERE status = 'active') as active_classes,
            (SELECT COUNT(*) FROM students WHERE DATE({$admissionDateCol}) BETWEEN ? AND ?) as new_students,
            (SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE payment_date BETWEEN ? AND ?) as recent_payments";
        
        $stmt = $db->prepare($stats_query);
        if (!$stmt) {
            throw new Exception('Failed to prepare statement: ' . $db->error);
        }
        $stmt->bind_param('ssss', $start_date, $end_date, $start_date, $end_date);
        if (!$stmt->execute()) {
            throw new Exception('Failed to execute query: ' . $stmt->error);
        }
        $statistics = $stmt->get_result()->fetch_assoc();
        
        // Get attendance trend (last 7 days)
        $attendance_trend_query = "SELECT 
            DATE(date) as attendance_date,
            COUNT(*) as total_marked,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
            ROUND(SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as attendance_rate
            FROM attendance
            WHERE date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(date)
            ORDER BY date DESC";
        
        $attendance_result = $db->query($attendance_trend_query);
        if (!$attendance_result) {
            throw new Exception('Attendance query failed: ' . $db->error);
        }
        $attendance_trend = $attendance_result->fetch_all(MYSQLI_ASSOC);
        
        // Get recent fee payments
        $recent_payments_query = "SELECT 
            fp.id,
            CONCAT(s.first_name, ' ', s.last_name) as student_name,
            s.{$admissionNumberCol} as admission_number,
            fp.amount as amount_paid,
            fp.fee_type,
            fp.payment_date,
            fp.payment_method
            FROM fee_payments fp
            JOIN students s ON fp.student_id = s.id
            ORDER BY fp.payment_date DESC
            LIMIT 10";
        
        $payments_result = $db->query($recent_payments_query);
        if (!$payments_result) {
            throw new Exception('Payments query failed: ' . $db->error);
        }
        $recent_payments = $payments_result->fetch_all(MYSQLI_ASSOC);
        
        // Get class enrollment distribution
        $class_enrollment_query = "SELECT 
            c.name as class_name,
            COUNT(s.id) as student_count,
            c.capacity,
            ROUND(COUNT(s.id) * 100.0 / NULLIF(c.capacity, 0), 2) as occupancy_rate
            FROM classes c
            LEFT JOIN students s ON c.id = s.class_id AND s.status = 'active'
            WHERE c.status = 'active'
            GROUP BY c.id, c.name, c.capacity
            ORDER BY c.name";
        
        $enrollment_result = $db->query($class_enrollment_query);
        if (!$enrollment_result) {
            throw new Exception('Enrollment query failed: ' . $db->error);
        }
        $class_enrollment = $enrollment_result->fetch_all(MYSQLI_ASSOC);
        
        // Get pending assessments count
        $pending_assessments_query = "SELECT 
            COUNT(DISTINCT s.id) as students_without_recent_assessment
            FROM students s
            LEFT JOIN assessments a ON s.id = a.student_id 
                AND a.date_recorded >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            WHERE s.status = 'active' AND a.id IS NULL";
        
        $assessments_result = $db->query($pending_assessments_query);
        if (!$assessments_result) {
            throw new Exception('Assessments query failed: ' . $db->error);
        }
        $pending_assessments = $assessments_result->fetch_assoc();
        
        // Get fee defaulters count (simplified - students with no payments)
        $defaulters_query = "SELECT 
            COUNT(*) as total_defaulters,
            0 as total_outstanding
            FROM students s
            WHERE s.status = 'active'
            AND s.id NOT IN (SELECT DISTINCT student_id FROM fee_payments)";
        
        $defaulters_result = $db->query($defaulters_query);
        $defaulters = $defaulters_result ? $defaulters_result->fetch_assoc() : ['total_defaulters' => 0, 'total_outstanding' => 0];
        if (!$defaulters) $defaulters = ['total_defaulters' => 0, 'total_outstanding' => 0];
        
        // Get upcoming events/alerts
        $alerts = [];
        
        // Check for low attendance rates
        $low_attendance_query = "SELECT 
            s.id,
            CONCAT(s.first_name, ' ', s.last_name) as name,
            COUNT(a.id) as total_days,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
            ROUND(SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(a.id), 2) as rate
            FROM students s
            JOIN attendance a ON s.id = a.student_id
            WHERE a.date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY s.id, s.first_name, s.last_name
            HAVING rate < 75
            LIMIT 5";
        
        $low_attendance_result = $db->query($low_attendance_query);
        if (!$low_attendance_result) {
            throw new Exception('Low attendance query failed: ' . $db->error);
        }
        $low_attendance_students = $low_attendance_result->fetch_all(MYSQLI_ASSOC);
        
        if (!empty($low_attendance_students)) {
            $alerts[] = [
                'type' => 'warning',
                'category' => 'attendance',
                'message' => count($low_attendance_students) . ' students with attendance below 75%',
                'data' => $low_attendance_students
            ];
        }
        
        if ($defaulters['total_defaulters'] > 0) {
            $alerts[] = [
                'type' => 'warning',
                'category' => 'fees',
                'message' => $defaulters['total_defaulters'] . ' students with outstanding fees',
                'data' => $defaulters
            ];
        }
        
        $response = [
            'statistics' => $statistics,
            'attendance_trend' => $attendance_trend,
            'recent_payments' => $recent_payments,
            'class_enrollment' => $class_enrollment,
            'pending_assessments' => $pending_assessments,
            'fee_defaulters' => $defaulters,
            'alerts' => $alerts,
            'date_range' => [
                'start' => $start_date,
                'end' => $end_date
            ],
            'generated_at' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to load dashboard', 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>
