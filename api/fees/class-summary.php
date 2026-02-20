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

$class_id = intval($_GET['class_id'] ?? 0);

try {
    $conn = getDBConnection();
    
    // Build query
    $query = "
        SELECT 
            s.id as student_id,
            s.admission_number,
            s.first_name,
            s.last_name,
            CONCAT(s.first_name, ' ', s.last_name) as name,
            c.name as class_name,
            s.expected_fees as total_expected,
            COALESCE(SUM(fp.amount), 0) as total_paid,
            s.expected_fees - COALESCE(SUM(fp.amount), 0) as balance,
            CASE 
                WHEN COALESCE(SUM(fp.amount), 0) >= s.expected_fees THEN 'paid'
                WHEN COALESCE(SUM(fp.amount), 0) > 0 THEN 'partial'
                ELSE 'unpaid'
            END as payment_status
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN fee_payments fp ON s.id = fp.student_id
        WHERE s.status = 'active'
    ";
    
    $params = [];
    $types = '';
    
    if ($class_id > 0) {
        $query .= " AND s.class_id = ?";
        $params[] = $class_id;
        $types .= 'i';
    }
    
    $query .= " GROUP BY s.id ORDER BY s.first_name, s.last_name";
    
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Calculate overall summary
    $total_students = count($students);
    $fully_paid = 0;
    $partial_paid = 0;
    $unpaid = 0;
    $total_expected_all = 0;
    $total_paid_all = 0;
    
    foreach ($students as $student) {
        if ($student['payment_status'] === 'paid') $fully_paid++;
        elseif ($student['payment_status'] === 'partial') $partial_paid++;
        else $unpaid++;
        
        $total_expected_all += $student['total_expected'];
        $total_paid_all += $student['total_paid'];
    }
    
    echo json_encode([
        'summary' => [
            'total_students' => $total_students,
            'fully_paid' => $fully_paid,
            'partial_paid' => $partial_paid,
            'unpaid' => $unpaid,
            'total_expected' => $total_expected_all,
            'total_collected' => $total_paid_all,
            'total_outstanding' => $total_expected_all - $total_paid_all
        ],
        'students' => $students
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
