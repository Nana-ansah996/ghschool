<?php
/**
 * Students API - List all students
 * GET /api/students/list.php
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Require login
if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized');
}

// Get query parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$status = isset($_GET['status']) ? sanitize($_GET['status']) : 'active';

// Build query
$whereConditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $whereConditions[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'sss';
}

if ($class_id > 0) {
    $whereConditions[] = "s.class_id = ?";
    $params[] = $class_id;
    $types .= 'i';
}

if (!empty($status) && $status !== 'all') {
    $whereConditions[] = "s.status = ?";
    $params[] = $status;
    $types .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countSql = "SELECT COUNT(*) as total FROM students s $whereClause";
$countStmt = $db->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalResult = $countStmt->get_result()->fetch_assoc();
$total = $totalResult['total'];

// Get students
$sql = "SELECT s.*, c.name as class_name 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        $whereClause 
        ORDER BY s.created_at DESC 
        LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = [
        'id' => $row['id'],
        'admission_number' => $row['admission_number'],
        'first_name' => $row['first_name'],
        'last_name' => $row['last_name'],
        'other_names' => $row['other_names'],
        'full_name' => trim($row['first_name'] . ' ' . ($row['other_names'] ?? '') . ' ' . $row['last_name']),
        'dob' => $row['dob'],
        'gender' => $row['gender'],
        'class_id' => $row['class_id'],
        'class_name' => $row['class_name'],
        'status' => $row['status'],
        'photo' => $row['photo'],
        'admission_date' => $row['admission_date'],
        'created_at' => $row['created_at']
    ];
}

jsonResponse(true, 'Students retrieved successfully', [
    'students' => $students,
    'pagination' => [
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ]
]);
