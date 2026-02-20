<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();

// Admin can view all, teachers can view their own
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $teacher_id = $_GET['teacher_id'] ?? null;
    
    // If not admin, can only view own workload
    if ($_SESSION['role'] === 'teacher' && $teacher_id != $_SESSION['user_id']) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }
    
    try {
        $db = getDBConnection();
        
        if ($teacher_id) {
            // Single teacher workload
            $teacher_query = "SELECT * FROM teachers WHERE id = ?";
            $stmt = $db->prepare($teacher_query);
            $stmt->bind_param('i', $teacher_id);
            $stmt->execute();
            $teacher = $stmt->get_result()->fetch_assoc();
            
            if (!$teacher) {
                http_response_code(404);
                echo json_encode(['error' => 'Teacher not found']);
                exit;
            }
            
            // Get assigned classes
            $classes_query = "SELECT 
                c.id,
                c.name as class_name,
                s.name as subject_name,
                COUNT(DISTINCT st.id) as student_count
                FROM teacher_class_subject tcs
                JOIN classes c ON tcs.class_id = c.id
                JOIN subjects s ON tcs.subject_id = s.id
                LEFT JOIN students st ON c.id = st.class_id AND st.status = 'active'
                WHERE tcs.teacher_id = ?
                GROUP BY c.id, c.name, s.name";
            
            $stmt = $db->prepare($classes_query);
            $stmt->bind_param('i', $teacher_id);
            $stmt->execute();
            $classes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Get total students taught
            $students_query = "SELECT COUNT(DISTINCT st.id) as total_students
                FROM teacher_class_subject tcs
                JOIN students st ON tcs.class_id = st.class_id
                WHERE tcs.teacher_id = ? AND st.status = 'active'";
            
            $stmt = $db->prepare($students_query);
            $stmt->bind_param('i', $teacher_id);
            $stmt->execute();
            $students_count = $stmt->get_result()->fetch_assoc();
            
            // Get assessment workload
            $assessment_query = "SELECT 
                COUNT(*) as assessments_recorded,
                COUNT(DISTINCT student_id) as students_assessed,
                COUNT(DISTINCT subject_id) as subjects_covered
                FROM assessments
                WHERE created_by = ?
                AND date_recorded >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            
            $stmt = $db->prepare($assessment_query);
            $stmt->bind_param('i', $teacher_id);
            $stmt->execute();
            $assessment_stats = $stmt->get_result()->fetch_assoc();
            
            $response = [
                'teacher' => $teacher,
                'workload' => [
                    'classes_assigned' => count($classes),
                    'total_students' => $students_count['total_students'],
                    'recent_assessments' => $assessment_stats['assessments_recorded']
                ],
                'classes' => $classes,
                'assessment_statistics' => $assessment_stats,
                'generated_at' => date('Y-m-d H:i:s')
            ];
            
            echo json_encode($response);
            
        } else {
            // All teachers workload summary (admin only)
            if ($_SESSION['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['error' => 'Access denied']);
                exit;
            }
            
            $summary_query = "SELECT 
                t.id,
                t.name,
                t.email,
                COUNT(DISTINCT tcs.class_id) as classes_count,
                COUNT(DISTINCT tcs.subject_id) as subjects_count,
                COUNT(DISTINCT s.id) as students_count
                FROM teachers t
                LEFT JOIN teacher_class_subject tcs ON t.id = tcs.teacher_id
                LEFT JOIN students s ON tcs.class_id = s.class_id AND s.status = 'active'
                WHERE t.status = 'active'
                GROUP BY t.id, t.name, t.email
                ORDER BY classes_count DESC";
            
            $result = $db->query($summary_query);
            $teachers = $result->fetch_all(MYSQLI_ASSOC);
            
            $response = [
                'teachers' => $teachers,
                'total_teachers' => count($teachers),
                'generated_at' => date('Y-m-d H:i:s')
            ];
            
            echo json_encode($response);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to generate report', 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>
