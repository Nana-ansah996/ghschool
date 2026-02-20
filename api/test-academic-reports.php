<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

echo "=== ACADEMIC REPORTS DIAGNOSTIC ===\n\n";

// Check auth
echo "Session check:\n";
echo "  User ID: " . ($_SESSION['user_id'] ?? 'NOT SET') . "\n";
echo "  Role: " . ($_SESSION['role'] ?? 'NOT SET') . "\n";
echo "  Username: " . ($_SESSION['username'] ?? 'NOT SET') . "\n\n";

if (!isset($_SESSION['user_id'])) {
    echo "✗ Not logged in\n";
    exit(1);
}

$db = getDBConnection();

// Test 1: Check assessments table structure
echo "1. ASSESSMENTS TABLE STRUCTURE:\n";
$result = $db->query("DESCRIBE assessments");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "  ✗ ERROR: " . $db->error . "\n";
}

// Test 2: Check if assessments table has data
echo "\n2. ASSESSMENTS DATA CHECK:\n";
$result = $db->query("SELECT COUNT(*) as cnt FROM assessments");
if ($result) {
    $count = $result->fetch_assoc()['cnt'];
    echo "  Total assessments: $count\n";
    if ($count > 0) {
        $sample = $db->query("SELECT * FROM assessments LIMIT 1")->fetch_assoc();
        echo "  Sample assessment:\n";
        foreach ($sample as $key => $value) {
            echo "    $key: $value\n";
        }
    }
} else {
    echo "  ✗ ERROR: " . $db->error . "\n";
}

// Test 3: Test academic summary query
echo "\n3. ACADEMIC SUMMARY QUERY TEST:\n";
$academic_year = 2026;
$term = null;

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
    LEFT JOIN assessments a ON s.id = a.subject_id AND a.academic_year = ?
    GROUP BY s.id, s.name ORDER BY avg_percentage DESC";

$stmt = $db->prepare($subject_query);
if (!$stmt) {
    echo "  ✗ Prepare failed: " . $db->error . "\n";
} else {
    echo "  ✓ Query prepared\n";
    $stmt->bind_param('i', $academic_year);
    if (!$stmt->execute()) {
        echo "  ✗ Execute failed: " . $stmt->error . "\n";
    } else {
        $subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo "  ✓ Query executed successfully\n";
        echo "  Results: " . count($subjects) . " subjects\n";
        if (count($subjects) > 0) {
            echo "  Sample: " . $subjects[0]['subject_name'] . " - " . ($subjects[0]['avg_percentage'] ?? 'N/A') . "%\n";
        }
    }
}

// Test 4: Test top students query
echo "\n4. TOP STUDENTS QUERY TEST:\n";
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
    WHERE a.academic_year = ?
    GROUP BY st.id, st.first_name, st.last_name, st.admission_number, c.name
    ORDER BY avg_percentage DESC
    LIMIT 10";

$stmt = $db->prepare($top_students_query);
if (!$stmt) {
    echo "  ✗ Prepare failed: " . $db->error . "\n";
} else {
    echo "  ✓ Query prepared\n";
    $stmt->bind_param('i', $academic_year);
    if (!$stmt->execute()) {
        echo "  ✗ Execute failed: " . $stmt->error . "\n";
    } else {
        $top_students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo "  ✓ Query executed successfully\n";
        echo "  Results: " . count($top_students) . " students\n";
        if (count($top_students) > 0) {
            echo "  Top student: " . $top_students[0]['name'] . " - " . round($top_students[0]['avg_percentage'], 1) . "%\n";
        }
    }
}

// Test 5: Test grade distribution query
echo "\n5. GRADE DISTRIBUTION QUERY TEST:\n";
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
    WHERE academic_year = ?
    GROUP BY grade_range ORDER BY grade_range";

$stmt = $db->prepare($grade_query);
if (!$stmt) {
    echo "  ✗ Prepare failed: " . $db->error . "\n";
} else {
    echo "  ✓ Query prepared\n";
    $stmt->bind_param('i', $academic_year);
    if (!$stmt->execute()) {
        echo "  ✗ Execute failed: " . $stmt->error . "\n";
    } else {
        $grades = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo "  ✓ Query executed successfully\n";
        echo "  Results: " . count($grades) . " grade ranges\n";
        foreach ($grades as $grade) {
            echo "    " . $grade['grade_range'] . ": " . $grade['count'] . "\n";
        }
    }
}

// Test 6: Test overall statistics query
echo "\n6. OVERALL STATISTICS QUERY TEST:\n";
$stats_query = "SELECT 
    COUNT(DISTINCT student_id) as total_students_assessed,
    COUNT(*) as total_assessments,
    AVG((score / max_score) * 100) as overall_average,
    MAX((score / max_score) * 100) as highest_score,
    MIN((score / max_score) * 100) as lowest_score
    FROM assessments
    WHERE academic_year = ?";

$stmt = $db->prepare($stats_query);
if (!$stmt) {
    echo "  ✗ Prepare failed: " . $db->error . "\n";
} else {
    echo "  ✓ Query prepared\n";
    $stmt->bind_param('i', $academic_year);
    if (!$stmt->execute()) {
        echo "  ✗ Execute failed: " . $stmt->error . "\n";
    } else {
        $statistics = $stmt->get_result()->fetch_assoc();
        echo "  ✓ Query executed successfully\n";
        echo "  Results:\n";
        foreach ($statistics as $key => $value) {
            echo "    $key: " . ($value ?? 'NULL') . "\n";
        }
    }
}

echo "\n=== DIAGNOSTIC COMPLETE ===\n";
