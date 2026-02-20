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

$student_id = intval($_GET['student_id'] ?? 0);

if ($student_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid student ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get student details
    $stmt = $conn->prepare("
        SELECT 
            s.id,
            s.admission_number,
            s.first_name,
            s.last_name,
            c.name as class_name
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.id = ?
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student_result = $stmt->get_result();
    if ($student_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Student not found']);
        exit;
    }
    $student = $student_result->fetch_assoc();
    
    // Get expected fees for student
    $stmt = $conn->prepare("SELECT expected_fees FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $expected_result = $stmt->get_result()->fetch_assoc();
    $total_expected = floatval($expected_result['expected_fees'] ?? 0);
    
    // Get total paid by fee type
    $stmt = $conn->prepare("
        SELECT 
            fp.fee_type,
            COALESCE(SUM(fp.amount), 0) as total_paid,
            COUNT(fp.id) as payment_count
        FROM fee_payments fp
        WHERE fp.student_id = ?
        GROUP BY fp.fee_type
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $fee_by_type = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Calculate overall totals
    $total_paid = 0;
    foreach ($fee_by_type as $fee) {
        $total_paid += $fee['total_paid'];
    }
    $total_balance = max(0, $total_expected - $total_paid);
    
    // Get recent payment history
    $stmt = $conn->prepare("
        SELECT 
            fp.id,
            fp.amount,
            fp.fee_type,
            fp.payment_date,
            fp.payment_method,
            fp.reference_number
        FROM fee_payments fp
        WHERE fp.student_id = ?
        ORDER BY fp.payment_date DESC, fp.created_at DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $recent_payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'student' => $student,
        'summary' => [
            'total_expected' => $total_expected,
            'total_paid' => $total_paid,
            'total_balance' => $total_balance,
            'payment_status' => $total_balance == 0 ? 'fully_paid' : ($total_paid > 0 ? 'partial' : 'unpaid')
        ],
        'fee_by_type' => $fee_by_type,
        'recent_payments' => $recent_payments
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
