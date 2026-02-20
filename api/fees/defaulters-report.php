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
    
    // Build base query
    $class_filter = $class_id > 0 ? " AND s.class_id = $class_id" : "";
    
    // Get students with outstanding balances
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
            (
                SELECT fp2.payment_date 
                FROM fee_payments fp2 
                WHERE fp2.student_id = s.id 
                ORDER BY fp2.payment_date DESC 
                LIMIT 1
            ) as last_payment_date
        FROM students s
        LEFT JOIN classes c ON s.class_id = c.id
        LEFT JOIN fee_payments fp ON s.id = fp.student_id
        WHERE s.status = 'active' AND s.expected_fees > 0 $class_filter
        GROUP BY s.id
        HAVING balance > 0
        ORDER BY balance DESC
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $defaulters = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Calculate summary
    $total_defaulters = count($defaulters);
    $total_outstanding = 0;
    
    foreach ($defaulters as $defaulter) {
        $total_outstanding += $defaulter['balance'];
    }
    
    // Get class-wise breakdown if not filtering by class
    $class_breakdown = [];
    if ($class_id == 0) {
        $stmt = $conn->prepare("
            SELECT 
                c.name as class_name,
                COUNT(DISTINCT s.id) as defaulter_count,
                SUM(s.expected_fees - COALESCE(fp_sum.total_paid, 0)) as total_outstanding
            FROM students s
            LEFT JOIN classes c ON s.class_id = c.id
            LEFT JOIN (
                SELECT student_id, SUM(amount) as total_paid
                FROM fee_payments
                GROUP BY student_id
            ) fp_sum ON s.id = fp_sum.student_id
            WHERE s.status = 'active' AND s.expected_fees > 0
            AND s.expected_fees - COALESCE(fp_sum.total_paid, 0) > 0
            GROUP BY c.id
            ORDER BY total_outstanding DESC
        ");
        $stmt->execute();
        $class_breakdown = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    echo json_encode([
        'summary' => [
            'total_defaulters' => $total_defaulters,
            'total_outstanding' => $total_outstanding,
            'average_debt' => $total_defaulters > 0 ? round($total_outstanding / $total_defaulters, 2) : 0
        ],
        'defaulters' => $defaulters,
        'class_breakdown' => $class_breakdown
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
