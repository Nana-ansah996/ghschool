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

// Only admin and accountant can record payments
if (!in_array($_SESSION['role'], ['admin', 'accountant'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin or accountant access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate input
$student_id = intval($input['student_id'] ?? 0);
$fee_type = trim($input['fee_type'] ?? ($input['fee_category_id'] ?? ''));
$amount = floatval($input['amount'] ?? ($input['amount_paid'] ?? 0));
$payment_date = trim($input['payment_date'] ?? '');
$payment_method = trim($input['payment_method'] ?? 'cash');
$reference_number = trim($input['reference_number'] ?? ($input['receipt_number'] ?? ''));
$remarks = trim($input['remarks'] ?? '');

// Map fee_category_id to fee_type if needed
$fee_type_map = ['1' => 'tuition', '2' => 'pta', '3' => 'feeding', '4' => 'other', '5' => 'other'];
if (is_numeric($fee_type) && isset($fee_type_map[$fee_type])) {
    $fee_type = $fee_type_map[$fee_type];
}

if ($student_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid student ID is required']);
    exit;
}

$valid_fee_types = ['tuition', 'pta', 'feeding', 'other'];
if (!in_array($fee_type, $valid_fee_types)) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid fee type is required (tuition, pta, feeding, other)']);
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

// Map payment methods
if ($payment_method === 'bank') {
    $payment_method = 'bank_transfer';
}
$valid_methods = ['cash', 'mobile_money', 'bank_transfer', 'cheque'];
if (!in_array($payment_method, $valid_methods)) {
    $payment_method = 'cash';
}

try {
    $conn = getDBConnection();
    
    // Check if student exists
    $stmt = $conn->prepare("SELECT first_name, last_name FROM students WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student_result = $stmt->get_result();
    if ($student_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Active student not found']);
        exit;
    }
    $student = $student_result->fetch_assoc();
    $student_name = $student['first_name'] . ' ' . $student['last_name'];
    
    // Generate reference number if empty
    if (empty($reference_number)) {
        $reference_number = 'RCP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }
    
    // Check if reference number already exists
    $stmt = $conn->prepare("SELECT id FROM fee_payments WHERE reference_number = ?");
    $stmt->bind_param("s", $reference_number);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(409);
        echo json_encode(['error' => 'Reference number already exists']);
        exit;
    }
    
    // Insert payment record
    $stmt = $conn->prepare("INSERT INTO fee_payments (student_id, amount, fee_type, payment_date, payment_method, reference_number, recorded_by, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $user_id = $_SESSION['user_id'];
    $stmt->bind_param("idssssiss", $student_id, $amount, $fee_type, $payment_date, $payment_method, $reference_number, $user_id, $remarks);
    
    if ($stmt->execute()) {
        $payment_id = $conn->insert_id;
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Payment recorded successfully',
            'payment_id' => $payment_id,
            'reference_number' => $reference_number
        ]);
    } else {
        throw new Exception('Failed to record payment');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
