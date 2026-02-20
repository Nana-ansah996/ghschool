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
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

if (empty($start_date) || empty($end_date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Start date and end date are required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get total collections by payment method
    $stmt = $conn->prepare("
        SELECT 
            payment_method,
            COUNT(*) as transaction_count,
            SUM(amount_paid) as total_amount
        FROM fee_payments
        WHERE payment_date BETWEEN ? AND ?
        GROUP BY payment_method
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $by_method = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get collections by fee category
    $stmt = $conn->prepare("
        SELECT 
            fc.name as fee_category,
            COUNT(fp.id) as payment_count,
            SUM(fp.amount_paid) as total_collected
        FROM fee_categories fc
        LEFT JOIN fee_payments fp ON fc.id = fp.fee_category_id 
            AND fp.payment_date BETWEEN ? AND ?
        GROUP BY fc.id
        ORDER BY total_collected DESC
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $by_category = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get daily collections
    $stmt = $conn->prepare("
        SELECT 
            payment_date,
            COUNT(*) as transaction_count,
            SUM(amount_paid) as daily_total
        FROM fee_payments
        WHERE payment_date BETWEEN ? AND ?
        GROUP BY payment_date
        ORDER BY payment_date
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $daily_collections = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get top paying students
    $stmt = $conn->prepare("
        SELECT 
            s.admission_number,
            s.first_name,
            s.last_name,
            c.name as class_name,
            SUM(fp.amount_paid) as total_paid,
            COUNT(fp.id) as payment_count
        FROM students s
        JOIN fee_payments fp ON s.id = fp.student_id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE fp.payment_date BETWEEN ? AND ?
        GROUP BY s.id
        ORDER BY total_paid DESC
        LIMIT 10
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $top_payers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get overall summary
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT fp.student_id) as unique_payers,
            COUNT(fp.id) as total_transactions,
            SUM(fp.amount_paid) as total_collected,
            AVG(fp.amount_paid) as average_payment,
            MIN(fp.amount_paid) as minimum_payment,
            MAX(fp.amount_paid) as maximum_payment
        FROM fee_payments fp
        WHERE fp.payment_date BETWEEN ? AND ?
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $summary = $stmt->get_result()->fetch_assoc();
    
    // Calculate total expected vs collected
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM students WHERE status = 'active') * (SELECT SUM(amount) FROM fee_categories) as total_expected
    ");
    $stmt->execute();
    $expected_data = $stmt->get_result()->fetch_assoc();
    $total_expected = $expected_data['total_expected'];
    $collection_rate = $total_expected > 0 ? round(($summary['total_collected'] / $total_expected) * 100, 2) : 0;
    
    echo json_encode([
        'period' => [
            'start_date' => $start_date,
            'end_date' => $end_date
        ],
        'summary' => [
            'total_collected' => $summary['total_collected'],
            'total_expected' => $total_expected,
            'collection_rate' => $collection_rate,
            'unique_payers' => $summary['unique_payers'],
            'total_transactions' => $summary['total_transactions'],
            'average_payment' => round($summary['average_payment'], 2),
            'minimum_payment' => $summary['minimum_payment'],
            'maximum_payment' => $summary['maximum_payment']
        ],
        'by_payment_method' => $by_method,
        'by_fee_category' => $by_category,
        'daily_collections' => $daily_collections,
        'top_payers' => $top_payers
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
