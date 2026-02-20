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

// Only admin can delete assessments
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
    echo json_encode(['error' => 'Valid assessment ID is required']);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Get assessment details before deletion
    $stmt = $conn->prepare("
        SELECT 
            a.id,
            s.first_name,
            s.last_name,
            sub.name as subject_name,
            t.name as term_name
        FROM assessments a
        JOIN students s ON a.student_id = s.id
        JOIN subjects sub ON a.subject_id = sub.id
        JOIN terms t ON a.term_id = t.id
        WHERE a.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Assessment not found']);
        exit;
    }
    
    $assessment = $result->fetch_assoc();
    $student_name = $assessment['first_name'] . ' ' . $assessment['last_name'];
    $subject_name = $assessment['subject_name'];
    $term_name = $assessment['term_name'];
    
    // Delete assessment
    $stmt = $conn->prepare("DELETE FROM assessments WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        log_activity($conn, $_SESSION['user_id'], 'DELETE_ASSESSMENT', "Deleted assessment for $student_name - Subject: $subject_name, Term: $term_name");
        
        echo json_encode([
            'success' => true,
            'message' => 'Assessment deleted successfully'
        ]);
    } else {
        throw new Exception('Failed to delete assessment');
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
