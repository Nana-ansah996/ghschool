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
$class_id = intval($_GET['class_id'] ?? 0);
$date = trim($_GET['date'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');
$student_id = intval($_GET['student_id'] ?? 0);

try {
    $conn = getDBConnection();
    
    // Build query
    $query = "
        SELECT 
            a.id,
            a.student_id,
            a.class_id,
            a.date,
            a.status,
            a.remarks,
            a.created_at,
            s.admission_number,
            s.first_name,
            s.last_name,
            c.name as class_name,
            u.full_name as recorded_by_name
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN classes c ON a.class_id = c.id
        LEFT JOIN users u ON a.recorded_by = u.id
        WHERE 1=1
    ";
    
    $params = [];
    $types = '';
    
    if ($class_id > 0) {
        $query .= " AND a.class_id = ?";
        $params[] = $class_id;
        $types .= 'i';
    }
    
    if ($student_id > 0) {
        $query .= " AND a.student_id = ?";
        $params[] = $student_id;
        $types .= 'i';
    }
    
    if (!empty($date)) {
        $query .= " AND a.date = ?";
        $params[] = $date;
        $types .= 's';
    }
    
    if (!empty($start_date) && !empty($end_date)) {
        $query .= " AND a.date BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ss';
    }
    
    $query .= " ORDER BY a.date DESC, s.first_name, s.last_name";
    
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $attendance = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode($attendance);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
