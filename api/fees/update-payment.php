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

// Only admin and accountant can update payments
if (!in_array($_SESSION['role'], ['admin', 'accountant'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin or accountant access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate input
$id = intval($input['id'] ?? 0);
$amount = floatval($input['amount'] ?? ($input['amount_paid'] ?? 0));
$payment_date = trim($input['payment_date'] ?? '');
$payment_method = trim($input['payment_method'] ?? 'cash');
$reference_number = trim($input['reference_number'] ?? ($input['receipt_number'] ?? ''));
$remarks = trim($input['remarks'] ?? '');

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid payment ID is required']);
    exit;
}

if ($amount <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Amount must be greater than zero']);
    exit;
}

if (empty($payment_date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Payment date is required']);
    exit;
}

if (!in_array($payment_method, ['cash', 'mobile_money', 'bank_transfer', 'cheque'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payment method']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Check if payment exists
    $stmt = $conn->prepare("
        SELECT 
            fp.id,
            fp.fee_type,
            s.first_name,
            s.last_name
        FROM fee_payments fp
        JOIN students s ON fp.student_id = s.id
        WHERE fp.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Payment record not found']);
        exit;
    }
    
    $payment = $result->fetch_assoc();
    $student_name = $payment['first_name'] . ' ' . $payment['last_name'];
    $fee_type = $payment['fee_type'];
    
    // Check if reference number is being changed and already exists
    if (!empty($reference_number)) {
        $stmt = $conn->prepare("SELECT id FROM fee_payments WHERE reference_number = ? AND id != ?");
        $stmt->bind_param("si", $reference_number, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'Reference number already exists']);
            exit;
        }
    }
    
    // Update payment
    $stmt = $conn->prepare("UPDATE fee_payments SET amount = ?, payment_date = ?, payment_method = ?, reference_number = ?, remarks = ? WHERE id = ?");
    $stmt->bind_param("dssssi", $amount, $payment_date, $payment_method, $reference_number, $remarks, $id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Payment updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update payment');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
