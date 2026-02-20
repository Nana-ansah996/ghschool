<?php
/**
 * Database Configuration
 * School Management System
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ghschool');

// Create database connection
$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($db->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $db->connect_error
    ]));
}

// Set charset to UTF-8
$db->set_charset('utf8mb4');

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
 * Alias for sanitizeInput
 * @param string $data
 * @return string
 */
function sanitize($data) {
    return sanitizeInput($data);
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
    // Ghana phone numbers: 10 digits starting with 0 or +233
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
