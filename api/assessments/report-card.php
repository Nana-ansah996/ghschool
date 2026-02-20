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
$term_id = intval($_GET['term_id'] ?? 0);
$assessment_type_filter = $_GET['assessment_type'] ?? null; // Optional filter: 'exam', 'test', etc.
$group_by_subject = isset($_GET['group_by_subject']) && $_GET['group_by_subject'] === 'true';

if ($student_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid student ID is required']);
    exit;
}

if ($term_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid term ID is required']);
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
            s.other_names,
            s.dob,
            s.gender,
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
    
    // Get term details
    $stmt = $conn->prepare("
        SELECT 
            t.id,
            t.name,
            t.start_date,
            t.end_date,
            ay.name as academic_year
        FROM terms t
        JOIN academic_years ay ON t.academic_year_id = ay.id
        WHERE t.id = ?
    ");
    $stmt->bind_param("i", $term_id);
    $stmt->execute();
    $term_result = $stmt->get_result();
    if ($term_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Term not found']);
        exit;
    }
    $term = $term_result->fetch_assoc();
    
    // Get assessments for the student in the term
    // Check database structure to determine which columns exist
    $columns_check = $conn->query("SHOW COLUMNS FROM assessments");
    $columns = [];
    while ($col = $columns_check->fetch_assoc()) {
        $columns[] = $col['Field'];
    }
    
    $has_old_structure = in_array('class_score', $columns) && in_array('total_score', $columns);
    $has_new_structure = in_array('assessment_type', $columns) && in_array('score', $columns);
    
    if ($has_new_structure) {
        // New structure: multiple assessment types per subject
        $query = "
            SELECT 
                a.id,
                a.subject_id,
                a.assessment_type,
                a.score,
                a.max_score,
                ROUND((a.score / a.max_score) * 100, 2) as percentage,
                CASE 
                    WHEN (a.score / a.max_score) * 100 >= 80 THEN 'A'
                    WHEN (a.score / a.max_score) * 100 >= 70 THEN 'B'
                    WHEN (a.score / a.max_score) * 100 >= 60 THEN 'C'
                    WHEN (a.score / a.max_score) * 100 >= 50 THEN 'D'
                    WHEN (a.score / a.max_score) * 100 >= 40 THEN 'E'
                    ELSE 'F'
                END as grade,
                a.remarks,
                sub.name as subject_name,
                sub.code as subject_code
            FROM assessments a
            JOIN subjects sub ON a.subject_id = sub.id
            WHERE a.student_id = ? AND a.term = ?";
        
        if ($assessment_type_filter) {
            $query .= " AND a.assessment_type = ?";
        }
        
        $query .= " ORDER BY sub.name, a.assessment_type";
        
        $stmt = $conn->prepare($query);
        
        if ($assessment_type_filter) {
            $stmt->bind_param("iss", $student_id, $term_id, $assessment_type_filter);
        } else {
            $stmt->bind_param("is", $student_id, $term_id);
        }
        
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Group by subject if requested
        if ($group_by_subject) {
            $grouped = [];
            foreach ($result as $row) {
                $subject_id = $row['subject_id'];
                if (!isset($grouped[$subject_id])) {
                    $grouped[$subject_id] = [
                        'subject_name' => $row['subject_name'],
                        'subject_code' => $row['subject_code'],
                        'assessment_type' => 'Combined',
                        'total_score' => 0,
                        'total_max' => 0,
                        'types' => []
                    ];
                }
                $grouped[$subject_id]['total_score'] += $row['score'];
                $grouped[$subject_id]['total_max'] += $row['max_score'];
                $grouped[$subject_id]['types'][] = $row['assessment_type'];
            }
            
            $assessments = [];
            foreach ($grouped as $subject) {
                $percentage = $subject['total_max'] > 0 ? round(($subject['total_score'] / $subject['total_max']) * 100, 2) : 0;
                $assessments[] = [
                    'subject_name' => $subject['subject_name'],
                    'subject_code' => $subject['subject_code'],
                    'assessment_type' => implode(', ', array_unique($subject['types'])),
                    'score' => $subject['total_score'],
                    'max_score' => $subject['total_max'],
                    'percentage' => $percentage,
                    'grade' => $percentage >= 80 ? 'A' : ($percentage >= 70 ? 'B' : ($percentage >= 60 ? 'C' : ($percentage >= 50 ? 'D' : ($percentage >= 40 ? 'E' : 'F')))),
                    'remarks' => ''
                ];
            }
        } else {
            $assessments = $result;
        }
    } else {
        // Old structure: single assessment per subject
        $stmt = $conn->prepare("
            SELECT 
                a.id,
                a.class_score,
                a.exam_score,
                a.total_score,
                a.grade,
                a.remarks,
                sub.name as subject_name,
                sub.code as subject_code,
                'exam' as assessment_type,
                ROUND((a.total_score / 100) * 100, 2) as percentage,
                a.total_score as score,
                100 as max_score
            FROM assessments a
            JOIN subjects sub ON a.subject_id = sub.id
            WHERE a.student_id = ? AND a.term_id = ?
            ORDER BY sub.name
        ");
        $stmt->bind_param("ii", $student_id, $term_id);
        $stmt->execute();
        $assessments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Calculate statistics
    $total_subjects = count($assessments);
    $total_score = 0;
    $total_max_score = 0;
    $grades = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0, 'F' => 0];
    
    foreach ($assessments as $assessment) {
        if (isset($assessment['score']) && isset($assessment['max_score'])) {
            $total_score += $assessment['score'];
            $total_max_score += $assessment['max_score'];
        } else if (isset($assessment['total_score'])) {
            $total_score += $assessment['total_score'];
            $total_max_score += 100; // Assume out of 100 for old structure
        }
        
        if (isset($grades[$assessment['grade']])) {
            $grades[$assessment['grade']]++;
        }
    }
    
    $average_percentage = $total_max_score > 0 ? round(($total_score / $total_max_score) * 100, 2) : 0;
    $overall_grade = calculate_grade($average_percentage);
    
    // Get attendance summary for the term
    $stmt = $conn->prepare("
        SELECT 
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count,
            COUNT(*) as total_days,
            ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / COUNT(*)) * 100, 2) as attendance_percentage
        FROM attendance a
        WHERE a.student_id = ? 
        AND a.date BETWEEN ? AND ?
    ");
    $stmt->bind_param("iss", $student_id, $term['start_date'], $term['end_date']);
    $stmt->execute();
    $attendance = $stmt->get_result()->fetch_assoc();
    
    // Get class rank
    $rank_query = "SELECT student_id, AVG(percentage) as avg_percentage FROM (";
    if ($has_new_structure) {
        $rank_query .= "SELECT student_id, (score / max_score) * 100 as percentage FROM assessments WHERE term = ?";
    } else {
        $rank_query .= "SELECT student_id, (total_score / 100) * 100 as percentage FROM assessments WHERE term_id = ?";
    }
    $rank_query .= ") as scores GROUP BY student_id ORDER BY avg_percentage DESC";
    
    $rank_stmt = $conn->prepare($rank_query);
    if ($has_new_structure) {
        $rank_stmt->bind_param("s", $term_id);
    } else {
        $rank_stmt->bind_param("i", $term_id);
    }
    $rank_stmt->execute();
    $rankings = $rank_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $class_rank = 0;
    $total_in_class = count($rankings);
    foreach ($rankings as $index => $rank_data) {
        if ($rank_data['student_id'] == $student_id) {
            $class_rank = $index + 1;
            break;
        }
    }
    
    // Prepare report card
    $report_card = [
        'student' => $student,
        'term' => $term,
        'assessments' => $assessments,
        'statistics' => [
            'total_subjects' => $total_subjects,
            'total_score' => $total_score,
            'total_max_score' => $total_max_score,
            'average_percentage' => $average_percentage,
            'overall_grade' => $overall_grade,
            'grade_distribution' => $grades,
            'class_rank' => $class_rank,
            'total_in_class' => $total_in_class
        ],
        'attendance' => $attendance,
        'filters' => [
            'assessment_type_filter' => $assessment_type_filter,
            'group_by_subject' => $group_by_subject
        ],
        'generated_at' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($report_card);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

function calculate_grade($score) {
    if ($score >= 80) return 'A';
    if ($score >= 70) return 'B';
    if ($score >= 60) return 'C';
    if ($score >= 50) return 'D';
    if ($score >= 40) return 'E';
    return 'F';
}
