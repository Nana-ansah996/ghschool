<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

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
$search = trim($_GET['search'] ?? '');
$student_id = intval($_GET['student_id'] ?? 0);
$fee_type = trim($_GET['fee_type'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');
$payment_method = trim($_GET['payment_method'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = min(100, max(1, intval($_GET['per_page'] ?? 20)));
$offset = ($page - 1) * $per_page;

try {
    $conn = getDBConnection();
    
    // Build base WHERE clause
    $where = "WHERE 1=1";
    $params = [];
    $types = '';
    
    if (!empty($search)) {
        $where .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ? OR fp.reference_number LIKE ?)";
        $searchTerm = "%{$search}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'ssss';
    }
    
    if ($student_id > 0) {
        $where .= " AND fp.student_id = ?";
        $params[] = $student_id;
        $types .= 'i';
    }
    
    if (!empty($fee_type)) {
        $where .= " AND fp.fee_type = ?";
        $params[] = $fee_type;
        $types .= 's';
    }
    
    if (!empty($start_date) && !empty($end_date)) {
        $where .= " AND fp.payment_date BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
        $types .= 'ss';
    }
    
    if (!empty($payment_method)) {
        $where .= " AND fp.payment_method = ?";
        $params[] = $payment_method;
        $types .= 's';
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM fee_payments fp JOIN students s ON fp.student_id = s.id $where";
    $countStmt = $conn->prepare($countQuery);
    if (!empty($params)) {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $total = $countStmt->get_result()->fetch_assoc()['total'];
    $countStmt->close();
    
    // Get summary
    $summaryQuery = "SELECT 
        COALESCE(SUM(fp.amount), 0) as total_collected,
        COUNT(*) as total_transactions,
        COUNT(DISTINCT fp.student_id) as unique_payers
        FROM fee_payments fp JOIN students s ON fp.student_id = s.id $where";
    $summaryStmt = $conn->prepare($summaryQuery);
    if (!empty($params)) {
        $summaryStmt->bind_param($types, ...$params);
    }
    $summaryStmt->execute();
    $summary = $summaryStmt->get_result()->fetch_assoc();
    $summaryStmt->close();
    
    // Build main query
    $query = "
        SELECT 
            fp.id,
            fp.student_id,
            fp.amount as amount_paid,
            fp.fee_type,
            fp.payment_date,
            fp.payment_method,
            fp.reference_number as receipt_number,
            fp.remarks,
            fp.created_at,
            s.admission_number,
            s.first_name,
            s.last_name,
            CONCAT(s.first_name, ' ', s.last_name) as student_name,
            c.name as class_name
        FROM fee_payments fp
        JOIN students s ON fp.student_id = s.id
        LEFT JOIN classes c ON s.class_id = c.id
        $where
        ORDER BY fp.payment_date DESC, fp.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $per_page;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $payments = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'data' => $payments,
        'pagination' => [
            'total' => (int)$total,
            'current_page' => $page,
            'per_page' => $per_page,
            'total_pages' => ceil($total / $per_page)
        ],
        'summary' => $summary
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
