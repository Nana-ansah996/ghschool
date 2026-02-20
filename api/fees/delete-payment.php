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

// Only admin can delete payments
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = intval($input['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid payment ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get payment details before deletion
    $stmt = $conn->prepare("
        SELECT 
            fp.id,
            fp.amount,
            fp.fee_type,
            fp.reference_number,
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
    $amount = $payment['amount'];
    
    // Delete payment
    $stmt = $conn->prepare("DELETE FROM fee_payments WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Payment record deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete payment');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
