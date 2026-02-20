<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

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
$status = $_GET['status'] ?? 'active';
$search = trim($_GET['search'] ?? '');

try {
    $conn = getDBConnection();
    $assignmentTable = getTeacherAssignmentTable($conn);
    
    // Build query
    $query = "
        SELECT 
            t.id,
            t.staff_id,
            t.first_name,
            t.last_name,
            t.phone,
            t.email,
            t.qualification,
            t.hire_date,
            t.status,
            COUNT(DISTINCT ts.id) as subject_count
        FROM teachers t
        LEFT JOIN {$assignmentTable} ts ON t.id = ts.teacher_id
        WHERE 1=1
    ";
    
    $params = [];
    $types = '';
    
    if ($status !== 'all') {
        $query .= " AND t.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if (!empty($search)) {
        $query .= " AND (t.first_name LIKE ? OR t.last_name LIKE ? OR t.staff_id LIKE ? OR t.email LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= 'ssss';
    }
    
    $query .= " GROUP BY t.id ORDER BY t.first_name, t.last_name";
    
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $teachers = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode($teachers);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
