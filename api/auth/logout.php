<?php
/**
 * Logout API Endpoint
 * School Management System
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Determine redirect target before clearing session
$portalRole = $_SESSION['portal_role'] ?? null;
$redirectTarget = $_GET['redirect'] ?? '';

$redirectMap = [
    'student' => '/ghschool/pages/student-login.php',
    'parent' => '/ghschool/pages/parent-login.php',
    'staff' => '/ghschool/pages/login.php',
    'portal' => '/ghschool/pages/student-login.php'
];

$redirectUrl = $redirectMap['staff'];

if (!empty($redirectTarget) && isset($redirectMap[$redirectTarget])) {
    $redirectUrl = $redirectMap[$redirectTarget];
} elseif ($portalRole === 'student') {
    $redirectUrl = $redirectMap['student'];
} elseif ($portalRole === 'parent') {
    $redirectUrl = $redirectMap['parent'];
}

// Log the logout action before destroying session
if (isLoggedIn()) {
    $user = getCurrentUser();
    logActivity($db, 'LOGOUT', "User logged out: " . ($user['username'] ?? 'unknown'));
}

// Logout user
logoutUser();

// Check if this is an API request
$isApiRequest = (
    isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
) || (
    isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false
);

if ($isApiRequest) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully',
        'redirect' => $redirectUrl
    ]);
    exit();
}

// Redirect to login page for regular requests
header('Location: ' . $redirectUrl);
exit();
