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

// Only admin can promote students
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
$student_id = intval($input['student_id'] ?? 0);
$new_class_id = intval($input['new_class_id'] ?? 0);
$academic_year_id = intval($input['academic_year_id'] ?? 0);
$remarks = trim($input['remarks'] ?? '');

if ($student_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid student ID is required']);
    exit;
}

if ($new_class_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid new class ID is required']);
    exit;
}

if ($academic_year_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid academic year ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    $conn->begin_transaction();
    
    // Get student details
    $stmt = $conn->prepare("SELECT id, first_name, last_name, class_id FROM students WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student_result = $stmt->get_result();
    
    if ($student_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Active student not found']);
        exit;
    }
    
    $student = $student_result->fetch_assoc();
    $old_class_id = $student['class_id'];
    $student_name = $student['first_name'] . ' ' . $student['last_name'];
    
    // Get old class name
    $old_class_name = 'N/A';
    if ($old_class_id) {
        $stmt = $conn->prepare("SELECT name FROM classes WHERE id = ?");
        $stmt->bind_param("i", $old_class_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $old_class_name = $result->fetch_assoc()['name'];
        }
    }
    
    // Get new class details
    $stmt = $conn->prepare("SELECT name, capacity FROM classes WHERE id = ?");
    $stmt->bind_param("i", $new_class_id);
    $stmt->execute();
    $class_result = $stmt->get_result();
    
    if ($class_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'New class not found']);
        exit;
    }
    
    $new_class = $class_result->fetch_assoc();
    $new_class_name = $new_class['name'];
    $capacity = $new_class['capacity'];
    
    // Check if new class has capacity
    $stmt = $conn->prepare("SELECT COUNT(*) as student_count FROM students WHERE class_id = ? AND status = 'active'");
    $stmt->bind_param("i", $new_class_id);
    $stmt->execute();
    $count_result = $stmt->get_result()->fetch_assoc();
    
    if ($count_result['student_count'] >= $capacity) {
        http_response_code(400);
        echo json_encode(['error' => 'New class has reached maximum capacity']);
        exit;
    }
    
    // Verify academic year exists
    $stmt = $conn->prepare("SELECT name FROM academic_years WHERE id = ?");
    $stmt->bind_param("i", $academic_year_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Academic year not found']);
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
    
    // Insert promotion record
    $promotion_date = date('Y-m-d');
    $stmt = $conn->prepare("INSERT INTO promotion_history (student_id, old_class_id, new_class_id, academic_year_id, promotion_date, remarks, promoted_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiissi", $student_id, $old_class_id, $new_class_id, $academic_year_id, $promotion_date, $remarks, $_SESSION['user_id']);
    $stmt->execute();
    $promotion_id = $conn->insert_id;
    
    // Update student's class
    $stmt = $conn->prepare("UPDATE students SET class_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_class_id, $student_id);
    $stmt->execute();
    
    // Log activity
    log_activity($conn, $_SESSION['user_id'], 'PROMOTE_STUDENT', "Promoted $student_name from $old_class_name to $new_class_name");
    
    $conn->commit();
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Student promoted successfully',
        'promotion_id' => $promotion_id,
        'old_class' => $old_class_name,
        'new_class' => $new_class_name
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
