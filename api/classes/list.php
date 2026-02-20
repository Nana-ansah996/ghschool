<?php
/**
 * Classes API - List all classes
 * GET /api/classes/list.php
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized');
}

// Resolve assignment table name for compatibility
$assignmentTable = getTeacherAssignmentTable($db);

// Get all classes with student counts
$sql = "SELECT c.*, 
        (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 'active') as student_count,
        (SELECT COUNT(*) FROM {$assignmentTable} ts WHERE ts.class_id = c.id) as teacher_count
        FROM classes c 
        ORDER BY c.id";

$result = $db->query($sql);

$classes = [];
while ($row = $result->fetch_assoc()) {
    $classes[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'capacity' => $row['capacity'],
        'student_count' => intval($row['student_count']),
        'teacher_count' => intval($row['teacher_count']),
        'available_slots' => $row['capacity'] - intval($row['student_count'])
    ];
}

jsonResponse(true, 'Classes retrieved successfully', ['classes' => $classes]);
