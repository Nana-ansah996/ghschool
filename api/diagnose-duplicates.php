<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

echo "=== DUPLICATE ASSESSMENT DIAGNOSIS ===\n\n";

if (!isset($_SESSION['user_id'])) {
    echo "Not logged in\n";
    exit(1);
}

$db = getDBConnection();

// Check table structure
echo "1. ASSESSMENTS TABLE STRUCTURE:\n";
$result = $db->query("DESCRIBE assessments");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "  ✗ ERROR: " . $db->error . "\n";
}

// Get student_id and term_id from query parameters (or use defaults for testing)
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 1;
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 1;

echo "\n2. CHECKING FOR DUPLICATES (Student ID: $student_id, Term ID: $term_id):\n";

// Check if the table has the old or new structure
$columns = [];
$result = $db->query("SHOW COLUMNS FROM assessments");
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}

$has_old_structure = in_array('class_score', $columns) && in_array('exam_score', $columns);
$has_new_structure = in_array('assessment_type', $columns) && in_array('score', $columns);

echo "  Table structure type:\n";
echo "    - Old structure (class_score, exam_score, total_score): " . ($has_old_structure ? "YES" : "NO") . "\n";
echo "    - New structure (assessment_type, score, max_score): " . ($has_new_structure ? "YES" : "NO") . "\n";

// Query based on structure
if ($has_old_structure && !$has_new_structure) {
    echo "\n3. ASSESSMENTS FOR THIS STUDENT (OLD STRUCTURE):\n";
    $query = "SELECT 
        a.id,
        a.student_id,
        a.subject_id,
        sub.name as subject_name,
        a.class_score,
        a.exam_score,
        a.total_score,
        a.grade,
        a.term_id
        FROM assessments a
        JOIN subjects sub ON a.subject_id = sub.id
        WHERE a.student_id = ? AND a.term_id = ?
        ORDER BY sub.name";
    
    $stmt = $db->prepare($query);
    $stmt->bind_param("ii", $student_id, $term_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $assessments = $result->fetch_all(MYSQLI_ASSOC);
    echo "  Total records: " . count($assessments) . "\n";
    
    // Group by subject to find duplicates
    $by_subject = [];
    foreach ($assessments as $assessment) {
        $subject_id = $assessment['subject_id'];
        if (!isset($by_subject[$subject_id])) {
            $by_subject[$subject_id] = [];
        }
        $by_subject[$subject_id][] = $assessment;
    }
    
    echo "\n4. DUPLICATE ANALYSIS:\n";
    foreach ($by_subject as $subject_id => $records) {
        if (count($records) > 1) {
            echo "  ✗ DUPLICATE FOUND - Subject ID $subject_id ({$records[0]['subject_name']}):\n";
            foreach ($records as $record) {
                echo "      ID: {$record['id']}, Total: {$record['total_score']}, Grade: {$record['grade']}\n";
            }
        } else {
            echo "  ✓ OK - Subject: {$records[0]['subject_name']}\n";
        }
    }
    
} else if ($has_new_structure) {
    echo "\n3. ASSESSMENTS FOR THIS STUDENT (NEW STRUCTURE):\n";
    $query = "SELECT 
        a.id,
        a.student_id,
        a.subject_id,
        sub.name as subject_name,
        a.assessment_type,
        a.score,
        a.max_score,
        a.term
        FROM assessments a
        JOIN subjects sub ON a.subject_id = sub.id
        WHERE a.student_id = ? AND a.term = ?
        ORDER BY sub.name, a.assessment_type";
    
    $stmt = $db->prepare($query);
    $stmt->bind_param("is", $student_id, $term_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $assessments = $result->fetch_all(MYSQLI_ASSOC);
    echo "  Total records: " . count($assessments) . "\n";
    
    // Group by subject to find duplicates
    $by_subject = [];
    foreach ($assessments as $assessment) {
        $key = $assessment['subject_id'] . '_' . $assessment['assessment_type'];
        if (!isset($by_subject[$key])) {
            $by_subject[$key] = [];
        }
        $by_subject[$key][] = $assessment;
    }
    
    echo "\n4. DUPLICATE ANALYSIS:\n";
    foreach ($by_subject as $key => $records) {
        if (count($records) > 1) {
            echo "  ✗ DUPLICATE FOUND - Subject: {$records[0]['subject_name']}, Type: {$records[0]['assessment_type']}:\n";
            foreach ($records as $record) {
                echo "      ID: {$record['id']}, Score: {$record['score']}/{$record['max_score']}\n";
            }
        } else {
            echo "  ✓ OK - Subject: {$records[0]['subject_name']}, Type: {$records[0]['assessment_type']}\n";
        }
    }
    
    // Check for multiple types per subject
    echo "\n5. MULTIPLE ASSESSMENT TYPES PER SUBJECT:\n";
    $subject_types = [];
    foreach ($assessments as $assessment) {
        $subject_id = $assessment['subject_id'];
        $subject_name = $assessment['subject_name'];
        if (!isset($subject_types[$subject_id])) {
            $subject_types[$subject_id] = [
                'name' => $subject_name,
                'types' => []
            ];
        }
        if (!in_array($assessment['assessment_type'], $subject_types[$subject_id]['types'])) {
            $subject_types[$subject_id]['types'][] = $assessment['assessment_type'];
        }
    }
    
    foreach ($subject_types as $subject_id => $data) {
        if (count($data['types']) > 1) {
            echo "  ⚠ Subject: {$data['name']} has " . count($data['types']) . " types: " . implode(', ', $data['types']) . "\n";
        } else {
            echo "  ✓ Subject: {$data['name']} has 1 type: {$data['types'][0]}\n";
        }
    }
}

echo "\n=== DIAGNOSIS COMPLETE ===\n";
