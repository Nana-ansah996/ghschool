<?php
/**
 * Production Configuration
 * School Management System
 * 
 * IMPORTANT: Update these values for production deployment
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'ghschool_user');  // Change to production DB user
define('DB_PASS', 'CHANGE_THIS_PASSWORD');  // IMPORTANT: Set strong password
define('DB_NAME', 'ghschool_prod');

// Environment
define('APP_ENV', 'production');  // production, staging, development
define('APP_DEBUG', false);  // Set to false in production

// Application Settings
define('APP_NAME', 'EduManage Ghana');
define('APP_URL', 'https://school.yourdomain.gh');  // Update with actual domain
define('APP_TIMEZONE', 'Africa/Accra');

// Session Configuration
define('SESSION_LIFETIME', 7200);  // 2 hours in seconds
define('SESSION_SECURE', true);  // Enable for HTTPS only
define('SESSION_HTTPONLY', true);

// Security Settings
define('HASH_COST', 12);  // Password hashing cost (increase for better security)
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900);  // 15 minutes in seconds

// File Upload Settings
define('UPLOAD_MAX_SIZE', 5242880);  // 5MB in bytes
define('UPLOAD_ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);
define('UPLOAD_DIR', __DIR__ . '/../uploads');

// Email Configuration (for future features)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM_EMAIL', 'noreply@school.yourdomain.gh');
define('SMTP_FROM_NAME', 'EduManage Ghana');

// Logging
define('LOG_ERRORS', true);
define('LOG_DIR', __DIR__ . '/../logs');
define('LOG_LEVEL', 'ERROR');  // ERROR, WARNING, INFO, DEBUG

// Backup Settings
define('BACKUP_DIR', __DIR__ . '/../backups');
define('BACKUP_RETENTION_DAYS', 30);

// API Settings
define('API_RATE_LIMIT', 100);  // Requests per minute
define('API_TIMEOUT', 30);  // Seconds

// Database Connection
$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($db->connect_error) {
    if (APP_DEBUG) {
        die(json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $db->connect_error
        ]));
    } else {
        error_log('Database connection failed: ' . $db->connect_error);
        die(json_encode([
            'success' => false,
            'message' => 'System temporarily unavailable. Please try again later.'
        ]));
    }
}

$db->set_charset('utf8mb4');

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Error reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_DIR . '/php-errors.log');
}

// Session configuration
ini_set('session.cookie_lifetime', SESSION_LIFETIME);
ini_set('session.cookie_secure', SESSION_SECURE);
ini_set('session.cookie_httponly', SESSION_HTTPONLY);
ini_set('session.cookie_samesite', 'Strict');

/**
 * Get database connection instance
 * @return mysqli
 */
function getDB() {
    global $db;
    return $db;
}

/**
 * Get database connection (alias for compatibility)
 * @return mysqli
 */
function getDBConnection() {
    global $db;
    return $db;
}

/**
 * Sanitize input data
 * @param string $data
 * @return string
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Ghana format)
 * @param string $phone
 * @return bool
 */
function validatePhone($phone) {
    $pattern = '/^(\+233|0)[2-9][0-9]{8}$/';
    return preg_match($pattern, $phone) === 1;
}

/**
 * Generate unique reference number
 * @param string $prefix
 * @return string
 */
function generateReference($prefix = 'REF') {
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Log error to file
 * @param string $message
 * @param string $level
 */
function logError($message, $level = 'ERROR') {
    if (!LOG_ERRORS) return;
    
    $logFile = LOG_DIR . '/' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] [$level] $message" . PHP_EOL;
    
    if (!is_dir(LOG_DIR)) {
        mkdir(LOG_DIR, 0755, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}
