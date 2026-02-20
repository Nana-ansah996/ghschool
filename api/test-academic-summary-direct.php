<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/plain');

session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

echo "=== ACADEMIC SUMMARY DIRECT TEST ===\n\n";

// Check auth
if (!isset($_SESSION['user_id'])) {
    echo "Not logged in\n";
    exit(1);
}

echo "User: " . $_SESSION['username'] . " (Role: " . $_SESSION['role'] . ")\n\n";

$db = getDBConnection();
$academic_year = 2026;
$term = null;

// Test the exact query from academic-summary.php
echo "Testing subject performance query...\n";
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
    echo "✗ Prepare failed: " . $db->error . "\n";
    exit(1);
}

$stmt->bind_param('i', $academic_year);
if (!$stmt->execute()) {
    echo "✗ Execute failed: " . $stmt->error . "\n";
    exit(1);
}

$subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
echo "✓ Query successful. Found " . count($subjects) . " subjects\n\n";

if (count($subjects) > 0) {
    echo "Sample subjects:\n";
    foreach (array_slice($subjects, 0, 3) as $subj) {
        echo "  - " . $subj['subject_name'] . ": " . ($subj['avg_percentage'] ?? 'N/A') . "% (" . $subj['students_assessed'] . " students)\n";
    }
} else {
    echo "No subjects found\n";
}

echo "\n=== TEST COMPLETE ===\n";
