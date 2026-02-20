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

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid payment ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get payment details
    $stmt = $conn->prepare("
        SELECT 
            fp.id,
            fp.student_id,
            fp.fee_type,
            fp.amount,
            fp.payment_date,
            fp.payment_method,
            fp.reference_number,
            fp.remarks,
            fp.created_at,
            s.admission_number,
            s.first_name,
            s.last_name,
            CONCAT(s.first_name, ' ', s.last_name) as student_name,
            c.name as class_name,
            u.full_name as recorded_by_name
        FROM fee_payments fp
        JOIN students s ON fp.student_id = s.id
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN users u ON fp.recorded_by = u.id
        WHERE fp.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Payment not found']);
        exit;
    }
    
    $payment = $result->fetch_assoc();
    echo json_encode($payment);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
