<?php
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../includes/auth.php';

checkAuth();

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'accountant') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $report_type = $_GET['type'] ?? 'summary';
    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? date('Y-m-t');
    $class_id = $_GET['class_id'] ?? null;
    
    try {
        $db = getDBConnection();
        
        if ($report_type === 'detailed') {
            // Detailed financial report
            $query = "SELECT 
                fp.id,
                fp.payment_date,
                s.admission_number,
                CONCAT(s.first_name, ' ', s.last_name) as student_name,
                c.name as class_name,
                fp.fee_type,
                fp.amount as amount_paid,
                fp.payment_method,
                fp.reference_number,
                fp.created_at
                FROM fee_payments fp
                JOIN students s ON fp.student_id = s.id
                LEFT JOIN classes c ON s.class_id = c.id
                WHERE fp.payment_date BETWEEN ? AND ?";
            
            if ($class_id) {
                $query .= " AND s.class_id = ?";
            }
            
            $query .= " ORDER BY fp.payment_date DESC";
            
            $stmt = $db->prepare($query);
            if ($class_id) {
                $stmt->bind_param('ssi', $start_date, $end_date, $class_id);
            } else {
                $stmt->bind_param('ss', $start_date, $end_date);
            }
            
            $stmt->execute();
            $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Calculate totals by fee type
            $totals_by_type = [];
            $grand_total = 0;
            
            foreach ($payments as $payment) {
                $fee_type = $payment['fee_type'];
                if (!isset($totals_by_type[$fee_type])) {
                    $totals_by_type[$fee_type] = 0;
                }
                $totals_by_type[$fee_type] += $payment['amount_paid'];
                $grand_total += $payment['amount_paid'];
            }
            
            $response = [
                'report_type' => 'detailed',
                'date_range' => ['start' => $start_date, 'end' => $end_date],
                'payments' => $payments,
                'summary' => [
                    'total_payments' => count($payments),
                    'grand_total' => $grand_total,
                    'by_fee_type' => $totals_by_type
                ],
                'generated_at' => date('Y-m-d H:i:s')
            ];
            
        } else {
            // Summary report
            $summary_query = "SELECT 
                fp.fee_type,
                COUNT(*) as transaction_count,
                SUM(fp.amount) as total_amount,
                AVG(fp.amount) as average_amount,
                MIN(fp.amount) as min_amount,
                MAX(fp.amount) as max_amount
                FROM fee_payments fp
                JOIN students s ON fp.student_id = s.id
                WHERE fp.payment_date BETWEEN ? AND ?";
            
            if ($class_id) {
                $summary_query .= " AND s.class_id = ?";
            }
            
            $summary_query .= " GROUP BY fp.fee_type";
            
            $stmt = $db->prepare($summary_query);
            if ($class_id) {
                $stmt->bind_param('ssi', $start_date, $end_date, $class_id);
            } else {
                $stmt->bind_param('ss', $start_date, $end_date);
            }
            
            $stmt->execute();
            $fee_types = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Get payment method distribution
            $payment_methods_query = "SELECT 
                fp.payment_method,
                COUNT(*) as count,
                SUM(fp.amount) as total_amount
                FROM fee_payments fp
                JOIN students s ON fp.student_id = s.id
                WHERE fp.payment_date BETWEEN ? AND ?";
            
            if ($class_id) {
                $payment_methods_query .= " AND s.class_id = ?";
            }
            
            $payment_methods_query .= " GROUP BY fp.payment_method";
            
            $stmt = $db->prepare($payment_methods_query);
            if ($class_id) {
                $stmt->bind_param('ssi', $start_date, $end_date, $class_id);
            } else {
                $stmt->bind_param('ss', $start_date, $end_date);
            }
            
            $stmt->execute();
            $payment_methods = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Get daily collection trend
            $daily_trend_query = "SELECT 
                DATE(fp.payment_date) as date,
                COUNT(*) as transactions,
                SUM(fp.amount) as total_collected
                FROM fee_payments fp
                JOIN students s ON fp.student_id = s.id
                WHERE fp.payment_date BETWEEN ? AND ?";
            
            if ($class_id) {
                $daily_trend_query .= " AND s.class_id = ?";
            }
            
            $daily_trend_query .= " GROUP BY DATE(fp.payment_date) ORDER BY date";
            
            $stmt = $db->prepare($daily_trend_query);
            if ($class_id) {
                $stmt->bind_param('ssi', $start_date, $end_date, $class_id);
            } else {
                $stmt->bind_param('ss', $start_date, $end_date);
            }
            
            $stmt->execute();
            $daily_trend = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            // Calculate grand totals
            $grand_total = array_sum(array_column($fee_types, 'total_amount'));
            $total_transactions = array_sum(array_column($fee_types, 'transaction_count'));
            
            $response = [
                'report_type' => 'summary',
                'date_range' => ['start' => $start_date, 'end' => $end_date],
                'overview' => [
                    'total_collected' => $grand_total,
                    'total_transactions' => $total_transactions,
                    'average_per_transaction' => $total_transactions > 0 ? round($grand_total / $total_transactions, 2) : 0
                ],
                'by_fee_type' => $fee_types,
                'by_payment_method' => $payment_methods,
                'daily_trend' => $daily_trend,
                'generated_at' => date('Y-m-d H:i:s')
            ];
        }
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to generate financial report', 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>
