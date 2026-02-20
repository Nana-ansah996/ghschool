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
$academic_year_id = intval($_GET['academic_year_id'] ?? 0);

if ($academic_year_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid academic year ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get academic year details
    $stmt = $conn->prepare("SELECT name FROM academic_years WHERE id = ?");
    $stmt->bind_param("i", $academic_year_id);
    $stmt->execute();
    $ay_result = $stmt->get_result();
    if ($ay_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Academic year not found']);
        exit;
    }
    $academic_year = $ay_result->fetch_assoc()['name'];
    
    // Check if tables exist
    $promotion_table_exists = $conn->query("SHOW TABLES LIKE 'promotion_history'")->num_rows > 0;
    $graduation_table_exists = $conn->query("SHOW TABLES LIKE 'graduation_history'")->num_rows > 0;
    
    // Get promotion statistics by class
    $promotions_by_class = [];
    if ($promotion_table_exists) {
        $stmt = $conn->prepare("
            SELECT 
                new_c.name as class_name,
                COUNT(ph.id) as promotion_count,
                COUNT(DISTINCT ph.student_id) as unique_students
            FROM promotion_history ph
            JOIN classes new_c ON ph.new_class_id = new_c.id
            WHERE ph.academic_year_id = ?
            GROUP BY new_c.id
            ORDER BY promotion_count DESC
        ");
        $stmt->bind_param("i", $academic_year_id);
        $stmt->execute();
        $promotions_by_class = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get graduation statistics
    $graduation_count = 0;
    $graduations_by_class = [];
    if ($graduation_table_exists) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as graduation_count
            FROM graduation_history
            WHERE academic_year_id = ?
        ");
        $stmt->bind_param("i", $academic_year_id);
        $stmt->execute();
        $graduation_count = $stmt->get_result()->fetch_assoc()['graduation_count'];
        
        // Get graduations by class
        $stmt = $conn->prepare("
            SELECT 
                c.name as class_name,
                COUNT(gh.id) as graduation_count
            FROM graduation_history gh
            LEFT JOIN classes c ON gh.class_id = c.id
            WHERE gh.academic_year_id = ?
            GROUP BY c.id
            ORDER BY graduation_count DESC
        ");
        $stmt->bind_param("i", $academic_year_id);
        $stmt->execute();
        $graduations_by_class = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Get total promotions
    $total_promotions = 0;
    if ($promotion_table_exists) {
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total_promotions
            FROM promotion_history
            WHERE academic_year_id = ?
        ");
        $stmt->bind_param("i", $academic_year_id);
        $stmt->execute();
        $total_promotions = $stmt->get_result()->fetch_assoc()['total_promotions'];
    }
    
    echo json_encode([
        'academic_year_id' => $academic_year_id,
        'academic_year' => $academic_year,
        'summary' => [
            'total_promotions' => $total_promotions,
            'total_graduations' => $graduation_count
        ],
        'promotions_by_class' => $promotions_by_class,
        'graduations_by_class' => $graduations_by_class
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
