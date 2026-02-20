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

// Only admin can graduate students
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
$student_ids = $input['student_ids'] ?? [];
$academic_year_id = intval($input['academic_year_id'] ?? 0);
$graduation_date = trim($input['graduation_date'] ?? date('Y-m-d'));
$remarks = trim($input['remarks'] ?? '');

if (!is_array($student_ids) || empty($student_ids)) {
    http_response_code(400);
    echo json_encode(['error' => 'Student IDs array is required']);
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
    
    // Verify academic year exists
    $stmt = $conn->prepare("SELECT name FROM academic_years WHERE id = ?");
    $stmt->bind_param("i", $academic_year_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Academic year not found']);
        exit;
    }
    
    // Create graduation history table if not exists
    $conn->query("
        CREATE TABLE IF NOT EXISTS graduation_history (
            id INT PRIMARY KEY AUTO_INCREMENT,
            student_id INT NOT NULL,
            class_id INT,
            academic_year_id INT NOT NULL,
            graduation_date DATE NOT NULL,
            remarks TEXT,
            graduated_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
            FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
            FOREIGN KEY (graduated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB
    ");
    
    $success_count = 0;
    $failed_count = 0;
    $errors = [];
    $graduated_students = [];
    
    foreach ($student_ids as $student_id) {
        $student_id = intval($student_id);
        
        // Get student details
        $stmt = $conn->prepare("SELECT id, first_name, last_name, class_id FROM students WHERE id = ? AND status = 'active'");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $student_result = $stmt->get_result();
        
        if ($student_result->num_rows === 0) {
            $failed_count++;
            $errors[] = "Student ID $student_id not found or not active";
            continue;
        }
        
        $student = $student_result->fetch_assoc();
        $student_name = $student['first_name'] . ' ' . $student['last_name'];
        $class_id = $student['class_id'];
        
        // Insert graduation record
        $stmt = $conn->prepare("INSERT INTO graduation_history (student_id, class_id, academic_year_id, graduation_date, remarks, graduated_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiissi", $student_id, $class_id, $academic_year_id, $graduation_date, $remarks, $_SESSION['user_id']);
        
        if (!$stmt->execute()) {
            $failed_count++;
            $errors[] = "Failed to create graduation record for $student_name";
            continue;
        }
        
        // Update student status to graduated
        $stmt = $conn->prepare("UPDATE students SET status = 'graduated' WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        
        if ($stmt->execute()) {
            $success_count++;
            $graduated_students[] = [
                'student_id' => $student_id,
                'name' => $student_name
            ];
        } else {
            $failed_count++;
            $errors[] = "Failed to update status for $student_name";
        }
    }
    
    $conn->commit();
    
    // Log activity
    log_activity($conn, $_SESSION['user_id'], 'GRADUATE_STUDENTS', "Graduated $success_count students");
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Graduation process completed',
        'success_count' => $success_count,
        'failed_count' => $failed_count,
        'graduated_students' => $graduated_students,
        'errors' => $errors
    ]);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
