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

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Only admin and teachers can delete attendance
if (!in_array($_SESSION['role'], ['admin', 'teacher'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden: Admin or teacher access required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = intval($input['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid attendance ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get attendance details before deletion
    $stmt = $conn->prepare("
        SELECT 
            a.id,
            a.date,
            a.status,
            s.first_name,
            s.last_name
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        WHERE a.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Attendance record not found']);
        exit;
    }
    
    $attendance = $result->fetch_assoc();
    $student_name = $attendance['first_name'] . ' ' . $attendance['last_name'];
    $date = $attendance['date'];
    
    // Delete attendance
    $stmt = $conn->prepare("DELETE FROM attendance WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        log_activity($conn, $_SESSION['user_id'], 'DELETE_ATTENDANCE', "Deleted attendance for $student_name on $date");
        
        echo json_encode([
            'success' => true,
            'message' => 'Attendance record deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete attendance record');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
