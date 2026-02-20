<?php
/**
 * Login API Endpoint
 * School Management System
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method');
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

// If JSON parsing failed, try form data
if (empty($input)) {
    $input = $_POST;
}

// Validate required fields
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

if (empty($username) || empty($password)) {
    jsonResponse(false, 'Username and password are required');
}

// Authenticate user
$user = authenticateUser($db, $username, $password);

if (!$user) {
    jsonResponse(false, 'Invalid username or password');
}

// Check for locked account response
if (is_array($user) && isset($user['error']) && $user['error'] === 'locked') {
    jsonResponse(false, $user['message']);
}

// Login successful - set session
if (loginUser($user)) {
    // Log successful login
    logActivity($db, 'LOGIN_SUCCESS', "User logged in: {$user['username']}");
    
    jsonResponse(true, 'Login successful', [
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role']
        ],
        'redirect' => '/ghschool/pages/dashboard.php'
    ]);
} else {
    jsonResponse(false, 'An error occurred during login');
}
