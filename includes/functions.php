<?php
/**
 * Common Utility Functions
 * School Management System
 */

/**
 * Check if a table exists in the current database.
 * @param mysqli $db
 * @param string $table
 * @return bool
 */
if (!function_exists('tableExists')) {
    function tableExists($db, $table) {
        static $cache = [];
        $key = strtolower($table);
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        if (!$db) {
            $cache[$key] = false;
            return false;
        }

        $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
        if ($stmt) {
            $stmt->bind_param('s', $table);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $cache[$key] = !empty($result) && intval($result['cnt']) > 0;
            return $cache[$key];
        }

        $result = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
        $cache[$key] = $result && $result->num_rows > 0;
        return $cache[$key];
    }
}

/**
 * Check if a column exists on a table in the current database.
 * @param mysqli $db
 * @param string $table
 * @param string $column
 * @return bool
 */
if (!function_exists('columnExists')) {
    function columnExists($db, $table, $column) {
        static $cache = [];
        $key = strtolower($table . '.' . $column);
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        if (!$db) {
            $cache[$key] = false;
            return false;
        }

        $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        if ($stmt) {
            $stmt->bind_param('ss', $table, $column);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $cache[$key] = !empty($result) && intval($result['cnt']) > 0;
            return $cache[$key];
        }

        $result = $db->query("SHOW COLUMNS FROM `" . $db->real_escape_string($table) . "` LIKE '" . $db->real_escape_string($column) . "'");
        $cache[$key] = $result && $result->num_rows > 0;
        return $cache[$key];
    }
}

/**
 * Resolve teacher assignment table name for compatibility.
 * @param mysqli $db
 * @return string
 */
if (!function_exists('getTeacherAssignmentTable')) {
    function getTeacherAssignmentTable($db) {
        if (tableExists($db, 'teacher_class_subject')) {
            return 'teacher_class_subject';
        }
        if (tableExists($db, 'teacher_subjects')) {
            return 'teacher_subjects';
        }
        return 'teacher_class_subject';
    }
}

/**
 * Resolve student admission number column for compatibility.
 * @param mysqli $db
 * @return string
 */
if (!function_exists('getStudentAdmissionNumberColumn')) {
    function getStudentAdmissionNumberColumn($db) {
        if (columnExists($db, 'students', 'admission_number')) {
            return 'admission_number';
        }
        if (columnExists($db, 'students', 'student_id')) {
            return 'student_id';
        }
        return 'admission_number';
    }
}

/**
 * Resolve student admission date column for compatibility.
 * @param mysqli $db
 * @return string
 */
if (!function_exists('getStudentAdmissionDateColumn')) {
    function getStudentAdmissionDateColumn($db) {
        if (columnExists($db, 'students', 'admission_date')) {
            return 'admission_date';
        }
        if (columnExists($db, 'students', 'enrollment_date')) {
            return 'enrollment_date';
        }
        return 'admission_date';
    }
}

/**
 * Format currency (Ghana Cedis)
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return 'GHS ' . number_format($amount, 2);
}

/**
 * Format date
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'Y-m-d') {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return 'N/A';
    }
    
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return 'Invalid Date';
    }
    
    return date($format, $timestamp);
}

/**
 * Format date to human readable format
 * @param string $date
 * @return string
 */
function formatDateHuman($date) {
    return formatDate($date, 'F j, Y');
}

/**
 * Format datetime
 * @param string $datetime
 * @return string
 */
function formatDateTime($datetime) {
    return formatDate($datetime, 'Y-m-d H:i:s');
}

/**
 * Calculate age from date of birth
 * @param string $dob
 * @return int
 */
function calculateAge($dob) {
    $birthDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($birthDate);
    return $age->y;
}

/**
 * Generate student ID
 * @param mysqli $db
 * @param int $classId
 * @return string
 */
function generateStudentId($db, $classId = null) {
    $year = date('Y');
    $prefix = 'STU';
    $idColumn = getStudentAdmissionNumberColumn($db);
    
    // Get last student ID for current year
    $sql = "SELECT {$idColumn} as student_id FROM students WHERE {$idColumn} LIKE ? ORDER BY id DESC LIMIT 1";
    $stmt = $db->prepare($sql);
    $pattern = $prefix . $year . '%';
    $stmt->bind_param('s', $pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastId = $row['student_id'];
        $number = (int)substr($lastId, -4) + 1;
    } else {
        $number = 1;
    }
    
    return $prefix . $year . str_pad($number, 4, '0', STR_PAD_LEFT);
}

/**
 * Generate admission number (alias for student ID generation)
 * @param mysqli $db
 * @param int $classId
 * @return string
 */
function generateAdmissionNumber($db, $classId = null) {
    return generateStudentId($db, $classId);
}

/**
 * Get current academic year
 * @return int
 */
function getCurrentAcademicYear() {
    $month = (int)date('m');
    $year = (int)date('Y');
    
    // Academic year starts in September
    if ($month >= 9) {
        return $year;
    } else {
        return $year - 1;
    }
}

/**
 * Get current term
 * @return int
 */
function getCurrentTerm() {
    $month = (int)date('m');
    
    // Term 1: September - December
    if ($month >= 9 && $month <= 12) {
        return 1;
    }
    // Term 2: January - April
    elseif ($month >= 1 && $month <= 4) {
        return 2;
    }
    // Term 3: May - August
    else {
        return 3;
    }
}

/**
 * Calculate grade from percentage
 * @param float $percentage
 * @return string
 */
function calculateGrade($percentage) {
    if ($percentage >= 80) {
        return 'A';
    } elseif ($percentage >= 70) {
        return 'B';
    } elseif ($percentage >= 60) {
        return 'C';
    } elseif ($percentage >= 50) {
        return 'D';
    } else {
        return 'F';
    }
}

/**
 * Get grade remark
 * @param string $grade
 * @return string
 */
function getGradeRemark($grade) {
    $remarks = [
        'A' => 'Excellent',
        'B' => 'Very Good',
        'C' => 'Good',
        'D' => 'Pass',
        'F' => 'Fail'
    ];
    
    return $remarks[$grade] ?? 'N/A';
}

/**
 * Send JSON response
 * @param bool $success
 * @param mixed $data
 * @param string $message
 * @param int $statusCode
 */
function sendJsonResponse($success, $data = null, $message = '', $statusCode = 200) {
    http_response_code($statusCode);
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

/**
 * JSON response helper (alias for API compatibility)
 * @param bool $success
 * @param string $message
 * @param mixed $data
 * @param int $statusCode
 */
function jsonResponse($success, $message = '', $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit;
}

/**
 * Validate required fields
 * @param array $data
 * @param array $required
 * @return array|bool Returns array of missing fields or true if all present
 */
function validateRequiredFields($data, $required) {
    $missing = [];
    
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $missing[] = $field;
        }
    }
    
    return empty($missing) ? true : $missing;
}

/**
 * Paginate results
 * @param mysqli $db
 * @param string $table
 * @param int $page
 * @param int $perPage
 * @param string $where
 * @param array $params
 * @return array
 */
function paginate($db, $table, $page = 1, $perPage = 20, $where = '', $params = []) {
    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM $table";
    if ($where) {
        $countSql .= " WHERE $where";
    }
    
    $stmt = $db->prepare($countSql);
    if (!empty($params)) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $total = $result->fetch_assoc()['total'];
    
    // Calculate pagination
    $totalPages = ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'offset' => $offset
    ];
}

/**
 * Upload file with validation
 * @param array $file $_FILES array element
 * @param string $uploadDir
 * @param array $allowedTypes
 * @param int $maxSize Maximum file size in bytes
 * @return array|bool Returns file info or false on error
 */
function uploadFile($file, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'], $maxSize = 5242880) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['error' => 'Invalid file upload'];
    }
    
    // Check for upload errors
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['error' => 'No file uploaded'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['error' => 'File exceeds maximum size limit'];
        default:
            return ['error' => 'Unknown upload error'];
    }
    
    // Check file size
    if ($file['size'] > $maxSize) {
        return ['error' => 'File size exceeds ' . formatFileSize($maxSize) . ' limit'];
    }
    
    // Check file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedTypes)) {
        return ['error' => 'File type not allowed. Allowed types: ' . implode(', ', $allowedTypes)];
    }
    
    // Validate MIME type
    $mimeValidation = validateFileMimeType($file['tmp_name'], $extension);
    if (!$mimeValidation['valid']) {
        return ['error' => $mimeValidation['error']];
    }
    
    // Generate unique filename
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . '/' . $filename;
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'size' => $file['size'],
            'extension' => $extension
        ];
    }
    
    return ['error' => 'Failed to save uploaded file'];
}

/**
 * Validate file MIME type matches extension
 * @param string $filePath
 * @param string $extension
 * @return array ['valid' => bool, 'error' => string]
 */
function validateFileMimeType($filePath, $extension) {
    // Define allowed MIME types for each extension
    $allowedMimes = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'txt' => ['text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed']
    ];
    
    // Get file MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if (!$finfo) {
        return ['valid' => false, 'error' => 'Unable to verify file type'];
    }
    
    $detectedMime = finfo_file($finfo, $filePath);
    finfo_close($finfo);
    
    if (!$detectedMime) {
        return ['valid' => false, 'error' => 'Unable to detect file type'];
    }
    
    // Check if extension has defined MIME types
    if (!isset($allowedMimes[$extension])) {
        return ['valid' => false, 'error' => 'Unsupported file extension'];
    }
    
    // Validate MIME type matches expected for extension
    if (!in_array($detectedMime, $allowedMimes[$extension])) {
        return [
            'valid' => false, 
            'error' => 'File content does not match extension. Possible file spoofing detected.'
        ];
    }
    
    return ['valid' => true, 'error' => ''];
}

/**
 * Format file size to human readable
 * @param int $bytes
 * @return string
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Check if uploaded file is a valid image
 * @param string $filePath
 * @return bool
 */
function isValidImage($filePath) {
    $imageInfo = @getimagesize($filePath);
    if ($imageInfo === false) {
        return false;
    }
    
    $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
    return in_array($imageInfo[2], $allowedTypes);
}

/**
 * Sanitize filename for safe storage
 * @param string $filename
 * @return string
 */
function sanitizeFilename($filename) {
    // Remove any path components
    $filename = basename($filename);
    
    // Replace spaces with underscores
    $filename = str_replace(' ', '_', $filename);
    
    // Remove any characters that aren't alphanumeric, underscores, hyphens, or periods
    $filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $filename);
    
    // Limit length
    if (strlen($filename) > 255) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $filename = substr($name, 0, 250 - strlen($ext)) . '.' . $ext;
    }
    
    return $filename;
}

/**
 * Generate random password
 * @param int $length
 * @return string
 */
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    $charLength = strlen($chars);
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $charLength - 1)];
    }
    
    return $password;
}

/**
 * Check if request is AJAX
 * @return bool
 */
if (!function_exists('isAjaxRequest')) {
    function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}

/**
 * Get request method
 * @return string
 */
function getRequestMethod() {
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}

/**
 * Redirect to URL
 * @param string $url
 */
function redirect($url) {
    header("Location: $url");
    exit;
}

/**
 * Get client IP address
 * @return string
 */
function getClientIP() {
    $ipAddress = '';
    
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ipAddress = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    return $ipAddress;
}

/**
 * Debug function - only in development
 * @param mixed $data
 */
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}
