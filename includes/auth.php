<?php
/**
 * Authentication Helper Functions
 * School Management System
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Secure session configuration
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', 3600); // 1 hour
    
    session_set_cookie_params([
        'lifetime' => 3600,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    session_start();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require user to be logged in, redirect to login if not
 * @param string $redirectUrl
 */
function requireLogin($redirectUrl = '/ghschool/pages/login.php') {
    if (!isLoggedIn()) {
        header("Location: $redirectUrl");
        exit();
    }
}

/**
 * Require user to be logged out, redirect to dashboard if logged in
 * @param string $redirectUrl
 */
function requireGuest($redirectUrl = '/ghschool/pages/dashboard.php') {
    if (isLoggedIn()) {
        header("Location: $redirectUrl");
        exit();
    }
}

/**
 * Get current logged in user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? ''
    ];
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Check if user has specific role
 * @param string|array $roles
 * @return bool
 */
function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = $_SESSION['role'] ?? '';
    
    if (is_array($roles)) {
        return in_array($userRole, $roles);
    }
    
    return $userRole === $roles;
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Check if user is teacher
 * @return bool
 */
function isTeacher() {
    return hasRole('teacher');
}

/**
 * Check if user is accountant
 * @return bool
 */
function isAccountant() {
    return hasRole('accountant');
}

/**
 * Require specific role(s), redirect if not authorized
 * @param string|array $roles
 * @param string $redirectUrl
 */
function requireRole($roles, $redirectUrl = '/ghschool/pages/dashboard.php') {
    requireLogin();
    
    if (!hasRole($roles)) {
        $_SESSION['error'] = 'You do not have permission to access this page.';
        header("Location: $redirectUrl");
        exit();
    }
}

/**
 * Login user - set session variables
 * @param array $user User data from database
 * @return bool
 */
function loginUser($user) {
    if (empty($user) || !isset($user['id'])) {
        return false;
    }
    
    // Regenerate session ID for security
    session_regenerate_id(true);

    // Clear any portal session data to avoid mixed roles
    clearPortalSession();
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['logged_in_at'] = time();
    
    return true;
}

/**
 * Clear staff session data
 */
function clearStaffSession() {
    unset(
        $_SESSION['user_id'],
        $_SESSION['username'],
        $_SESSION['email'],
        $_SESSION['role'],
        $_SESSION['full_name'],
        $_SESSION['logged_in_at']
    );
}

/**
 * Clear portal (student/parent) session data
 */
function clearPortalSession() {
    unset(
        $_SESSION['portal_role'],
        $_SESSION['student_id'],
        $_SESSION['student_admission_number'],
        $_SESSION['student_full_name'],
        $_SESSION['student_class_id'],
        $_SESSION['guardian_id'],
        $_SESSION['guardian_name'],
        $_SESSION['guardian_relationship'],
        $_SESSION['portal_logged_in_at']
    );
}

/**
 * Check if portal (student/parent) user is logged in
 * @return bool
 */
function isPortalLoggedIn() {
    return !empty($_SESSION['portal_role']) && !empty($_SESSION['student_id']);
}

/**
 * Get portal role (student/parent)
 * @return string|null
 */
function getPortalRole() {
    return $_SESSION['portal_role'] ?? null;
}

/**
 * Login student - set portal session variables
 * @param array $student Student data from database
 * @return bool
 */
function loginStudent($student) {
    if (empty($student) || !isset($student['id'])) {
        return false;
    }

    session_regenerate_id(true);
    clearStaffSession();
    clearPortalSession();

    $_SESSION['portal_role'] = 'student';
    $_SESSION['student_id'] = $student['id'];
    $_SESSION['student_admission_number'] = $student['admission_number'] ?? '';
    $_SESSION['student_full_name'] = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
    $_SESSION['student_class_id'] = $student['class_id'] ?? null;
    $_SESSION['portal_logged_in_at'] = time();

    return true;
}

/**
 * Login parent - set portal session variables
 * @param array $guardian Guardian data
 * @param array $student Student data
 * @return bool
 */
function loginParent($guardian, $student) {
    if (empty($guardian) || !isset($guardian['id']) || empty($student) || !isset($student['id'])) {
        return false;
    }

    session_regenerate_id(true);
    clearStaffSession();
    clearPortalSession();

    $_SESSION['portal_role'] = 'parent';
    $_SESSION['student_id'] = $student['id'];
    $_SESSION['student_admission_number'] = $student['admission_number'] ?? '';
    $_SESSION['student_full_name'] = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
    $_SESSION['student_class_id'] = $student['class_id'] ?? null;
    $_SESSION['guardian_id'] = $guardian['id'];
    $_SESSION['guardian_name'] = $guardian['full_name'] ?? '';
    $_SESSION['guardian_relationship'] = $guardian['relationship'] ?? '';
    $_SESSION['portal_logged_in_at'] = time();

    return true;
}

/**
 * Require portal login (student or parent)
 * @param string $redirectUrl
 */
function requirePortalLogin($redirectUrl = '/ghschool/pages/student-login.php') {
    if (!isPortalLoggedIn()) {
        header("Location: $redirectUrl");
        exit();
    }
}

/**
 * Require portal guest (not logged in)
 * Redirect to portal if already logged in
 * @param string $redirectUrl
 */
function requirePortalGuest($redirectUrl = '/ghschool/pages/student-portal.php') {
    if (isPortalLoggedIn()) {
        header("Location: $redirectUrl");
        exit();
    }
}

/**
 * Logout user - destroy session
 */
function logoutUser() {
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Authenticate user with username/email and password
 * @param mysqli $db
 * @param string $username
 * @param string $password
 * @return array|false User data on success, false on failure
 */
function authenticateUser($db, $username, $password) {
    // Check if account is locked
    if (isAccountLocked($db, $username)) {
        return ['error' => 'locked', 'message' => 'Account is temporarily locked. Please try again later.'];
    }
    
    $sql = "SELECT id, username, email, password, role, full_name, status 
            FROM users 
            WHERE (username = ? OR email = ?) AND status = 'active'";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param('ss', $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        recordFailedLogin($db, $username);
        return false;
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        recordFailedLogin($db, $username);
        return false;
    }
    
    // Clear failed login attempts on successful login
    clearFailedLogins($db, $username);
    
    // Remove password from returned data
    unset($user['password']);
    
    return $user;
}

/**
 * Set flash message
 * @param string $type success, error, warning, info
 * @param string $message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Check if there is a flash message
 * @return bool
 */
function hasFlashMessage() {
    return isset($_SESSION['flash']);
}

/**
 * Check authentication and return if authenticated
 * Sends 401 response and exits if not authenticated
 */
function checkAuth() {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized', 'message' => 'Please log in to access this resource']);
        exit;
    }
}

/**
 * Validate CSRF token
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Log user activity
 * @param mysqli $db
 * @param string $action
 * @param string $details
 */
function logActivity($db, $actionOrUserId, $detailsOrAction = '', $details = '') {
    if (!$db) {
        return;
    }

    $userId = null;
    $action = '';
    $detailsText = '';

    if (is_numeric($actionOrUserId) && $detailsOrAction !== '') {
        $userId = (int)$actionOrUserId;
        $action = (string)$detailsOrAction;
        $detailsText = (string)$details;
    } else {
        $userId = getCurrentUserId();
        $action = (string)$actionOrUserId;
        $detailsText = (string)$detailsOrAction;
    }

    if (empty($action)) {
        return;
    }

    if ($userId === null && !isLoggedIn()) {
        return;
    }

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

    if (!function_exists('columnExists')) {
        function columnExists($db, $table, $column) {
            $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
            if ($stmt) {
                $stmt->bind_param('ss', $table, $column);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                return !empty($result) && intval($result['cnt']) > 0;
            }
            return false;
        }
    }

    $detailsColumn = 'details';
    if (columnExists($db, 'activity_log', 'details')) {
        $detailsColumn = 'details';
    } elseif (columnExists($db, 'activity_log', 'description')) {
        $detailsColumn = 'description';
    }

    $columns = ['user_id', 'action', $detailsColumn, 'ip_address'];
    $placeholders = '?, ?, ?, ?';
    $types = 'isss';
    $params = [$userId, $action, $detailsText, $ipAddress];

    if (columnExists($db, 'activity_log', 'user_agent')) {
        $columns[] = 'user_agent';
        $placeholders .= ', ?';
        $types .= 's';
        $params[] = $userAgent;
    }

    $sql = "INSERT INTO activity_log (" . implode(', ', $columns) . ", created_at) VALUES (" . $placeholders . ", NOW())";
    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();
    }
}

if (!function_exists('log_activity')) {
    function log_activity($db, $userId, $action = '', $details = '') {
        return logActivity($db, $userId, $action, $details);
    }
}

/**
 * Validate password complexity
 * Requirements: min 8 chars, uppercase, lowercase, number, special char
 * @param string $password
 * @return array ['valid' => bool, 'errors' => array]
 */
function validatePasswordComplexity($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = 'Password must contain at least one special character (!@#$%^&*)';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Record failed login attempt
 * @param mysqli $db
 * @param string $username
 */
function recordFailedLogin($db, $username) {
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Check if login_attempts table exists, create if not
    $db->query("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(100) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_username (username),
        INDEX idx_attempt_time (attempt_time)
    ) ENGINE=InnoDB");
    
    $stmt = $db->prepare("INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)");
    if ($stmt) {
        $stmt->bind_param('ss', $username, $ipAddress);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Check if account is locked due to too many failed attempts
 * @param mysqli $db
 * @param string $username
 * @return bool
 */
function isAccountLocked($db, $username) {
    $maxAttempts = 5;
    $lockoutMinutes = 15;
    
    // Check if table exists
    $tableCheck = $db->query("SHOW TABLES LIKE 'login_attempts'");
    if ($tableCheck->num_rows === 0) {
        return false;
    }
    
    $stmt = $db->prepare(
        "SELECT COUNT(*) as attempts FROM login_attempts 
         WHERE username = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL ? MINUTE)"
    );
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param('si', $username, $lockoutMinutes);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return $result['attempts'] >= $maxAttempts;
}

/**
 * Clear failed login attempts for user
 * @param mysqli $db
 * @param string $username
 */
function clearFailedLogins($db, $username) {
    $tableCheck = $db->query("SHOW TABLES LIKE 'login_attempts'");
    if ($tableCheck->num_rows === 0) {
        return;
    }
    
    $stmt = $db->prepare("DELETE FROM login_attempts WHERE username = ?");
    if ($stmt) {
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Get remaining lockout time in minutes
 * @param mysqli $db
 * @param string $username
 * @return int
 */
function getLockoutTimeRemaining($db, $username) {
    $lockoutMinutes = 15;
    
    $tableCheck = $db->query("SHOW TABLES LIKE 'login_attempts'");
    if ($tableCheck->num_rows === 0) {
        return 0;
    }
    
    $stmt = $db->prepare(
        "SELECT MAX(attempt_time) as last_attempt FROM login_attempts WHERE username = ?"
    );
    if (!$stmt) {
        return 0;
    }
    
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$result['last_attempt']) {
        return 0;
    }
    
    $lastAttempt = strtotime($result['last_attempt']);
    $unlockTime = $lastAttempt + ($lockoutMinutes * 60);
    $remaining = $unlockTime - time();
    
    return max(0, ceil($remaining / 60));
}

/**
 * Require CSRF token validation for POST requests
 * Sends 403 response and exits if token is invalid
 */
function requireCSRFToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        
        if (!validateCSRFToken($token)) {
            http_response_code(403);
            if (isAjaxRequest()) {
                echo json_encode(['error' => 'Invalid CSRF token']);
            } else {
                echo 'Invalid or missing CSRF token. Please refresh the page and try again.';
            }
            exit;
        }
    }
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
 * Output CSRF token hidden input field for forms
 * @return string
 */
function csrfField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Get CSRF token for JavaScript/AJAX requests
 * @return string
 */
function getCSRFToken() {
    return generateCSRFToken();
}
