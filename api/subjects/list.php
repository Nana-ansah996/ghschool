<?php
/**
 * Subjects API - List all subjects
 * GET /api/subjects/list.php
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

// Get all subjects with class assignment counts
$sql = "SELECT s.*, 
        (SELECT COUNT(DISTINCT cs.class_id) FROM class_subjects cs WHERE cs.subject_id = s.id) as class_count,
        (SELECT COUNT(DISTINCT ts.teacher_id) FROM {$assignmentTable} ts WHERE ts.subject_id = s.id) as teacher_count
        FROM subjects s 
        ORDER BY s.name";

$result = $db->query($sql);

$subjects = [];
while ($row = $result->fetch_assoc()) {
    $subjects[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'code' => $row['code'],
        'description' => $row['description'],
        'class_count' => intval($row['class_count']),
        'teacher_count' => intval($row['teacher_count'])
    ];
}

jsonResponse(true, 'Subjects retrieved successfully', ['subjects' => $subjects]);
