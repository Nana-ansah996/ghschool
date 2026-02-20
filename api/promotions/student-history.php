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
            s.status,
            c.name as current_class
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
    
    // Check if promotion history table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'promotion_history'");
    $promotions = [];
    
    if ($table_check->num_rows > 0) {
        // Get promotion history
        $stmt = $conn->prepare("
            SELECT 
                ph.id,
                ph.promotion_date,
                ph.remarks,
                old_c.name as old_class,
                new_c.name as new_class,
                ay.name as academic_year,
                u.full_name as promoted_by
            FROM promotion_history ph
            LEFT JOIN classes old_c ON ph.old_class_id = old_c.id
            JOIN classes new_c ON ph.new_class_id = new_c.id
            JOIN academic_years ay ON ph.academic_year_id = ay.id
            LEFT JOIN users u ON ph.promoted_by = u.id
            WHERE ph.student_id = ?
            ORDER BY ph.promotion_date DESC, ph.created_at DESC
        ");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $promotions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    // Check if graduation history table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'graduation_history'");
    $graduation = null;
    
    if ($table_check->num_rows > 0) {
        // Get graduation record if exists
        $stmt = $conn->prepare("
            SELECT 
                gh.id,
                gh.graduation_date,
                gh.remarks,
                c.name as graduated_from_class,
                ay.name as academic_year,
                u.full_name as graduated_by
            FROM graduation_history gh
            LEFT JOIN classes c ON gh.class_id = c.id
            JOIN academic_years ay ON gh.academic_year_id = ay.id
            LEFT JOIN users u ON gh.graduated_by = u.id
            WHERE gh.student_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $graduation = $result->fetch_assoc();
        }
    }
    
    echo json_encode([
        'student' => $student,
        'promotion_count' => count($promotions),
        'promotions' => $promotions,
        'graduation' => $graduation
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
