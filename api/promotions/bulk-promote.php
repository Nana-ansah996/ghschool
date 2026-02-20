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

// Only admin can promote multiple students
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Validate input
$old_class_id = intval($input['old_class_id'] ?? 0);
$new_class_id = intval($input['new_class_id'] ?? 0);
$academic_year_id = intval($input['academic_year_id'] ?? 0);
$student_ids = $input['student_ids'] ?? [];

if ($old_class_id <= 0 || $new_class_id <= 0 || $academic_year_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid class IDs and academic year ID are required']);
    exit;
}

if (!is_array($student_ids) || empty($student_ids)) {
    http_response_code(400);
    echo json_encode(['error' => 'Student IDs array is required']);
    exit;
}

try {
    $conn = getDBConnection();
    $conn->begin_transaction();
    
    // Verify classes exist
    $stmt = $conn->prepare("SELECT name, capacity FROM classes WHERE id = ?");
    $stmt->bind_param("i", $new_class_id);
    $stmt->execute();
    $new_class_result = $stmt->get_result();
    if ($new_class_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'New class not found']);
        exit;
    }
    $new_class = $new_class_result->fetch_assoc();
    $capacity = $new_class['capacity'];
    
    // Check capacity
    $stmt = $conn->prepare("SELECT COUNT(*) as student_count FROM students WHERE class_id = ? AND status = 'active'");
    $stmt->bind_param("i", $new_class_id);
    $stmt->execute();
    $current_count = $stmt->get_result()->fetch_assoc()['student_count'];
    
    if (($current_count + count($student_ids)) > $capacity) {
        http_response_code(400);
        echo json_encode(['error' => 'New class does not have enough capacity for all students']);
        exit;
    }
    
    // Create promotion history table if not exists
    $conn->query("
        CREATE TABLE IF NOT EXISTS promotion_history (
            id INT PRIMARY KEY AUTO_INCREMENT,
            student_id INT NOT NULL,
            old_class_id INT,
            new_class_id INT NOT NULL,
            academic_year_id INT NOT NULL,
            promotion_date DATE NOT NULL,
            remarks TEXT,
            promoted_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (old_class_id) REFERENCES classes(id) ON DELETE SET NULL,
            FOREIGN KEY (new_class_id) REFERENCES classes(id) ON DELETE CASCADE,
            FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
            FOREIGN KEY (promoted_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB
    ");
    
    $promotion_date = date('Y-m-d');
    $success_count = 0;
    $failed_count = 0;
    $errors = [];
    
    foreach ($student_ids as $student_id) {
        $student_id = intval($student_id);
        
        // Verify student exists and is in old class
        $stmt = $conn->prepare("SELECT id, first_name, last_name FROM students WHERE id = ? AND class_id = ? AND status = 'active'");
        $stmt->bind_param("ii", $student_id, $old_class_id);
        $stmt->execute();
        $student_result = $stmt->get_result();
        
        if ($student_result->num_rows === 0) {
            $failed_count++;
            $errors[] = "Student ID $student_id not found in old class or not active";
            continue;
        }
        
        $student = $student_result->fetch_assoc();
        
        // Insert promotion record
        $remarks = "Bulk promotion from class";
        $stmt = $conn->prepare("INSERT INTO promotion_history (student_id, old_class_id, new_class_id, academic_year_id, promotion_date, remarks, promoted_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiissi", $student_id, $old_class_id, $new_class_id, $academic_year_id, $promotion_date, $remarks, $_SESSION['user_id']);
        
        if (!$stmt->execute()) {
            $failed_count++;
            $errors[] = "Failed to create promotion record for student ID $student_id";
            continue;
        }
        
        // Update student's class
        $stmt = $conn->prepare("UPDATE students SET class_id = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_class_id, $student_id);
        
        if ($stmt->execute()) {
            $success_count++;
        } else {
            $failed_count++;
            $errors[] = "Failed to update class for student ID $student_id";
        }
    }
    
    $conn->commit();
    
    // Log activity
    log_activity($conn, $_SESSION['user_id'], 'BULK_PROMOTION', "Bulk promoted $success_count students from class ID $old_class_id to $new_class_id");
    
    echo json_encode([
        'success' => true,
        'message' => 'Bulk promotion completed',
        'success_count' => $success_count,
        'failed_count' => $failed_count,
        'errors' => $errors
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
