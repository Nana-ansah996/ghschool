<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $student_id = $_GET['student_id'] ?? null;
    $academic_year = $_GET['academic_year'] ?? date('Y');
    $term = $_GET['term'] ?? null;
    
    if (!$student_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Student ID is required']);
        exit;
    }
    
    try {
        $db = getDBConnection();
        
        // Get student details
        $student_query = "SELECT s.*, c.name as class_name 
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.id = ?";
        
        $stmt = $db->prepare($student_query);
        $stmt->bind_param('i', $student_id);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        
        if (!$student) {
            http_response_code(404);
            echo json_encode(['error' => 'Student not found']);
            exit;
        }
        
        // Get assessment results
        $assessment_query = "SELECT 
            a.id,
            s.name as subject_name,
            a.assessment_type,
            a.score,
            a.max_score,
            ROUND((a.score / a.max_score) * 100, 2) as percentage,
            a.term,
            a.academic_year,
            a.date_recorded
            FROM assessments a
            LEFT JOIN subjects s ON a.subject_id = s.id
            WHERE a.student_id = ? AND a.academic_year = ?";
        
        if ($term) {
            $assessment_query .= " AND a.term = ?";
            $stmt = $db->prepare($assessment_query);
            $stmt->bind_param('iis', $student_id, $academic_year, $term);
        } else {
            $stmt = $db->prepare($assessment_query);
            $stmt->bind_param('ii', $student_id, $academic_year);
        }
        
        $stmt->execute();
        $assessments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Get attendance summary
        $attendance_query = "SELECT 
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
            ROUND(SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as attendance_rate
            FROM attendance 
            WHERE student_id = ? AND YEAR(date) = ?";
        
        $stmt = $db->prepare($attendance_query);
        $stmt->bind_param('ii', $student_id, $academic_year);
        $stmt->execute();
        $attendance = $stmt->get_result()->fetch_assoc();
        
        // Calculate overall performance
        $total_score = 0;
        $total_max = 0;
        $subject_count = 0;
        
        foreach ($assessments as $assessment) {
            $total_score += $assessment['score'];
            $total_max += $assessment['max_score'];
            $subject_count++;
        }
        
        $overall_percentage = $total_max > 0 ? round(($total_score / $total_max) * 100, 2) : 0;
        
        // Get class rank
        $rank_query = "SELECT student_id, AVG((score / max_score) * 100) as avg_percentage
            FROM assessments
            WHERE academic_year = ? AND student_id IN (
                SELECT id FROM students WHERE class_id = (SELECT class_id FROM students WHERE id = ?)
            )
            GROUP BY student_id
            ORDER BY avg_percentage DESC";
        
        $stmt = $db->prepare($rank_query);
        $stmt->bind_param('ii', $academic_year, $student_id);
        $stmt->execute();
        $rankings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        $rank = 0;
        foreach ($rankings as $index => $ranking) {
            if ($ranking['student_id'] == $student_id) {
                $rank = $index + 1;
                break;
            }
        }
        
        $response = [
            'student' => $student,
            'academic_year' => $academic_year,
            'term' => $term,
            'assessments' => $assessments,
            'attendance' => $attendance,
            'overall_performance' => [
                'total_score' => $total_score,
                'total_max' => $total_max,
                'percentage' => $overall_percentage,
                'subjects_assessed' => $subject_count,
                'class_rank' => $rank,
                'total_in_class' => count($rankings)
            ],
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
