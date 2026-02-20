<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $academic_year = $_GET['academic_year'] ?? date('Y');
    $term = $_GET['term'] ?? null;
    $class_id = $_GET['class_id'] ?? null;
    
    try {
        $db = getDBConnection();
        
        // Build subject performance query
        $subject_query = "SELECT 
            s.id,
            s.name as subject_name,
            COUNT(DISTINCT a.student_id) as students_assessed,
            AVG(a.score) as avg_score,
            AVG(a.max_score) as avg_max_score,
            ROUND(AVG((a.score / a.max_score) * 100), 2) as avg_percentage,
            MAX((a.score / a.max_score) * 100) as highest_percentage,
            MIN((a.score / a.max_score) * 100) as lowest_percentage
            FROM subjects s
            LEFT JOIN assessments a ON s.id = a.subject_id AND a.academic_year = ?";
        
        $params = [$academic_year];
        $types = 'i';
        
        if ($term) {
            $subject_query .= " AND a.term = ?";
            $params[] = $term;
            $types .= 's';
        }
        
        if ($class_id) {
            $subject_query .= " AND a.student_id IN (SELECT id FROM students WHERE class_id = ?)";
            $params[] = $class_id;
            $types .= 'i';
        }
        
        $subject_query .= " GROUP BY s.id, s.name ORDER BY avg_percentage DESC";
        
        $stmt = $db->prepare($subject_query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Get top performing students
        $top_students_query = "SELECT 
            st.id,
            CONCAT(st.first_name, ' ', st.last_name) as name,
            st.admission_number,
            c.name as class_name,
            AVG((a.score / a.max_score) * 100) as avg_percentage,
            COUNT(a.id) as assessments_taken
            FROM students st
            JOIN assessments a ON st.id = a.student_id
            LEFT JOIN classes c ON st.class_id = c.id
            WHERE a.academic_year = ?";
        
        $params = [$academic_year];
        $types = 'i';
        
        if ($term) {
            $top_students_query .= " AND a.term = ?";
            $params[] = $term;
            $types .= 's';
        }
        
        if ($class_id) {
            $top_students_query .= " AND st.class_id = ?";
            $params[] = $class_id;
            $types .= 'i';
        }
        
        $top_students_query .= " GROUP BY st.id, st.first_name, st.last_name, st.admission_number, c.name
            ORDER BY avg_percentage DESC
            LIMIT 10";
        
        $stmt = $db->prepare($top_students_query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $top_students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Get grade distribution
        $grade_query = "SELECT 
            CASE 
                WHEN (score / max_score) * 100 >= 80 THEN 'A (80-100%)'
                WHEN (score / max_score) * 100 >= 70 THEN 'B (70-79%)'
                WHEN (score / max_score) * 100 >= 60 THEN 'C (60-69%)'
                WHEN (score / max_score) * 100 >= 50 THEN 'D (50-59%)'
                ELSE 'F (Below 50%)'
            END as grade_range,
            COUNT(*) as count
            FROM assessments
            WHERE academic_year = ?";
        
        $params = [$academic_year];
        $types = 'i';
        
        if ($term) {
            $grade_query .= " AND term = ?";
            $params[] = $term;
            $types .= 's';
        }
        
        if ($class_id) {
            $grade_query .= " AND student_id IN (SELECT id FROM students WHERE class_id = ?)";
            $params[] = $class_id;
            $types .= 'i';
        }
        
        $grade_query .= " GROUP BY grade_range ORDER BY grade_range";
        
        $stmt = $db->prepare($grade_query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $grade_distribution = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Get overall statistics
        $stats_query = "SELECT 
            COUNT(DISTINCT student_id) as total_students_assessed,
            COUNT(*) as total_assessments,
            AVG((score / max_score) * 100) as overall_average,
            MAX((score / max_score) * 100) as highest_score,
            MIN((score / max_score) * 100) as lowest_score
            FROM assessments
            WHERE academic_year = ?";
        
        $params = [$academic_year];
        $types = 'i';
        
        if ($term) {
            $stats_query .= " AND term = ?";
            $params[] = $term;
            $types .= 's';
        }
        
        if ($class_id) {
            $stats_query .= " AND student_id IN (SELECT id FROM students WHERE class_id = ?)";
            $params[] = $class_id;
            $types .= 'i';
        }
        
        $stmt = $db->prepare($stats_query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $statistics = $stmt->get_result()->fetch_assoc();
        
        $response = [
            'academic_year' => $academic_year,
            'term' => $term,
            'class_id' => $class_id,
            'statistics' => $statistics,
            'subject_performance' => $subjects,
            'top_students' => $top_students,
            'grade_distribution' => $grade_distribution,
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
