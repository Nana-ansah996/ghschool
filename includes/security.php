<?php
/**
 * Security Helper Functions
 * School Management System
 */

// Encryption key - In production, store this in environment variable
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY') ?: 'ghschool_default_key_change_in_production_2024');

/**
 * Encrypt sensitive data
 * @param string $data
 * @return string|false
 */
function encryptData($data) {
    if (empty($data)) {
        return $data;
    }
    
    $cipher = 'AES-256-CBC';
    $ivLength = openssl_cipher_iv_length($cipher);
    $iv = openssl_random_pseudo_bytes($ivLength);
    
    $encrypted = openssl_encrypt($data, $cipher, ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);
    
    if ($encrypted === false) {
        return false;
    }
    
    // Prepend IV to encrypted data
    return base64_encode($iv . $encrypted);
}

/**
 * Decrypt sensitive data
 * @param string $encryptedData
 * @return string|false
 */
function decryptData($encryptedData) {
    if (empty($encryptedData)) {
        return $encryptedData;
    }
    
    $cipher = 'AES-256-CBC';
    $ivLength = openssl_cipher_iv_length($cipher);
    
    $data = base64_decode($encryptedData);
    if ($data === false) {
        return false;
    }
    
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    
    return openssl_decrypt($encrypted, $cipher, ENCRYPTION_KEY, OPENSSL_RAW_DATA, $iv);
}

/**
 * Hash sensitive data (one-way, for comparison)
 * @param string $data
 * @return string
 */
function hashSensitiveData($data) {
    return hash_hmac('sha256', $data, ENCRYPTION_KEY);
}

/**
 * Rate limiting check
 * @param mysqli $db
 * @param string $identifier IP address or user ID
 * @param string $action Action being rate limited
 * @param int $maxRequests Maximum requests allowed
 * @param int $windowSeconds Time window in seconds
 * @return array ['allowed' => bool, 'remaining' => int, 'reset_at' => timestamp]
 */
function checkRateLimit($db, $identifier, $action, $maxRequests = 60, $windowSeconds = 60) {
    // Ensure rate_limits table exists
    $db->query("CREATE TABLE IF NOT EXISTS rate_limits (
        id INT PRIMARY KEY AUTO_INCREMENT,
        identifier VARCHAR(255) NOT NULL,
        action VARCHAR(100) NOT NULL,
        request_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_identifier_action (identifier, action),
        INDEX idx_request_time (request_time)
    ) ENGINE=InnoDB");
    
    // Clean old entries
    $db->query("DELETE FROM rate_limits WHERE request_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    
    // Count recent requests
    $stmt = $db->prepare(
        "SELECT COUNT(*) as count FROM rate_limits 
         WHERE identifier = ? AND action = ? 
         AND request_time > DATE_SUB(NOW(), INTERVAL ? SECOND)"
    );
    $stmt->bind_param('ssi', $identifier, $action, $windowSeconds);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $currentCount = $result['count'];
    $stmt->close();
    
    $allowed = $currentCount < $maxRequests;
    
    if ($allowed) {
        // Record this request
        $stmt = $db->prepare("INSERT INTO rate_limits (identifier, action) VALUES (?, ?)");
        $stmt->bind_param('ss', $identifier, $action);
        $stmt->execute();
        $stmt->close();
    }
    
    return [
        'allowed' => $allowed,
        'remaining' => max(0, $maxRequests - $currentCount - 1),
        'reset_at' => time() + $windowSeconds,
        'limit' => $maxRequests
    ];
}

/**
 * Enforce rate limit - exits with 429 if exceeded
 * @param mysqli $db
 * @param string $action
 * @param int $maxRequests
 * @param int $windowSeconds
 */
function enforceRateLimit($db, $action, $maxRequests = 60, $windowSeconds = 60) {
    $identifier = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $result = checkRateLimit($db, $identifier, $action, $maxRequests, $windowSeconds);
    
    // Set rate limit headers
    header('X-RateLimit-Limit: ' . $result['limit']);
    header('X-RateLimit-Remaining: ' . $result['remaining']);
    header('X-RateLimit-Reset: ' . $result['reset_at']);
    
    if (!$result['allowed']) {
        http_response_code(429);
        header('Retry-After: ' . $windowSeconds);
        echo json_encode([
            'error' => 'Rate limit exceeded',
            'message' => 'Too many requests. Please try again later.',
            'retry_after' => $windowSeconds
        ]);
        exit;
    }
}

/**
 * Log error to file
 * @param string $message
 * @param string $level ERROR, WARNING, INFO, DEBUG
 * @param array $context Additional context data
 */
function logError($message, $level = 'ERROR', $context = []) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/error_' . date('Y-m-d') . '.log';
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $userId = $_SESSION['user_id'] ?? 'guest';
    $uri = $_SERVER['REQUEST_URI'] ?? 'N/A';
    
    $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
    
    $logEntry = sprintf(
        "[%s] [%s] [IP: %s] [User: %s] [URI: %s] %s%s\n",
        $timestamp,
        $level,
        $ip,
        $userId,
        $uri,
        $message,
        $contextStr
    );
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Log security event
 * @param string $event
 * @param array $details
 */
function logSecurityEvent($event, $details = []) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/security_' . date('Y-m-d') . '.log';
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $userId = $_SESSION['user_id'] ?? 'guest';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'N/A';
    
    $logEntry = sprintf(
        "[%s] [SECURITY] [IP: %s] [User: %s] [Event: %s] [UA: %s] %s\n",
        $timestamp,
        $ip,
        $userId,
        $event,
        substr($userAgent, 0, 100),
        json_encode($details)
    );
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    
    // Check for critical events that need alerts
    $criticalEvents = ['brute_force_detected', 'sql_injection_attempt', 'unauthorized_access', 'suspicious_activity'];
    if (in_array($event, $criticalEvents)) {
        triggerSecurityAlert($event, $details);
    }
}

/**
 * Trigger security alert
 * @param string $event
 * @param array $details
 */
function triggerSecurityAlert($event, $details = []) {
    $alertDir = __DIR__ . '/../logs/alerts';
    if (!is_dir($alertDir)) {
        mkdir($alertDir, 0755, true);
    }
    
    $alertFile = $alertDir . '/alert_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.json';
    
    $alert = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'severity' => 'CRITICAL',
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_id' => $_SESSION['user_id'] ?? null,
        'details' => $details,
        'server' => $_SERVER['SERVER_NAME'] ?? 'localhost',
        'acknowledged' => false
    ];
    
    file_put_contents($alertFile, json_encode($alert, JSON_PRETTY_PRINT));
    
    // In production, you could also send email/SMS alerts here
    // sendAlertEmail($alert);
}

/**
 * Check for security alerts
 * @return array
 */
function getUnacknowledgedAlerts() {
    $alertDir = __DIR__ . '/../logs/alerts';
    if (!is_dir($alertDir)) {
        return [];
    }
    
    $alerts = [];
    $files = glob($alertDir . '/alert_*.json');
    
    foreach ($files as $file) {
        $alert = json_decode(file_get_contents($file), true);
        if ($alert && !$alert['acknowledged']) {
            $alert['file'] = basename($file);
            $alerts[] = $alert;
        }
    }
    
    // Sort by timestamp descending
    usort($alerts, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    return $alerts;
}

/**
 * Acknowledge security alert
 * @param string $filename
 * @return bool
 */
function acknowledgeAlert($filename) {
    $alertFile = __DIR__ . '/../logs/alerts/' . basename($filename);
    
    if (!file_exists($alertFile)) {
        return false;
    }
    
    $alert = json_decode(file_get_contents($alertFile), true);
    if (!$alert) {
        return false;
    }
    
    $alert['acknowledged'] = true;
    $alert['acknowledged_at'] = date('Y-m-d H:i:s');
    $alert['acknowledged_by'] = $_SESSION['user_id'] ?? 'system';
    
    return file_put_contents($alertFile, json_encode($alert, JSON_PRETTY_PRINT)) !== false;
}

/**
 * Detect and log suspicious activity
 * @param string $activity
 * @param array $data
 */
function detectSuspiciousActivity($activity, $data = []) {
    $suspicious = false;
    $reason = '';
    
    switch ($activity) {
        case 'login':
            // Check for multiple failed logins
            if (isset($data['failed_count']) && $data['failed_count'] >= 3) {
                $suspicious = true;
                $reason = 'Multiple failed login attempts';
            }
            break;
            
        case 'request':
            // Check for SQL injection patterns
            $input = $data['input'] ?? '';
            if (preg_match('/(\bunion\b|\bselect\b|\bdrop\b|\binsert\b|\bdelete\b|\bupdate\b).*(\bfrom\b|\binto\b|\btable\b)/i', $input)) {
                $suspicious = true;
                $reason = 'Possible SQL injection attempt';
            }
            // Check for XSS patterns
            if (preg_match('/<script|javascript:|on\w+=/i', $input)) {
                $suspicious = true;
                $reason = 'Possible XSS attempt';
            }
            break;
            
        case 'file_upload':
            // Check for dangerous file extensions
            $ext = strtolower($data['extension'] ?? '');
            $dangerous = ['php', 'phtml', 'php3', 'php4', 'php5', 'exe', 'sh', 'bat', 'cmd'];
            if (in_array($ext, $dangerous)) {
                $suspicious = true;
                $reason = 'Dangerous file upload attempt';
            }
            break;
    }
    
    if ($suspicious) {
        logSecurityEvent('suspicious_activity', [
            'activity' => $activity,
            'reason' => $reason,
            'data' => $data
        ]);
    }
    
    return $suspicious;
}

/**
 * Sanitize and validate all input data
 * @param array $data
 * @return array
 */
function sanitizeAllInput($data) {
    $sanitized = [];
    
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $sanitized[$key] = sanitizeAllInput($value);
        } else {
            // Detect suspicious patterns before sanitizing
            detectSuspiciousActivity('request', ['input' => $value, 'field' => $key]);
            
            // Sanitize
            $sanitized[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }
    }
    
    return $sanitized;
}

/**
 * Set security headers
 */
function setSecurityHeaders() {
    // Prevent clickjacking
    header('X-Frame-Options: SAMEORIGIN');
    
    // Prevent MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // XSS Protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Referrer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://fonts.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'");
    
    // Permissions Policy
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    
    // Cache control for sensitive pages
    if (isset($_SESSION['user_id']) || isset($_SESSION['student_id']) || isset($_SESSION['guardian_id'])) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

/**
 * API versioning helper
 * @param string $requestedVersion
 * @param string $minVersion
 * @param string $currentVersion
 * @return array
 */
function checkAPIVersion($requestedVersion, $minVersion = '1.0', $currentVersion = '1.0') {
    if (empty($requestedVersion)) {
        $requestedVersion = $currentVersion;
    }
    
    $requested = floatval($requestedVersion);
    $min = floatval($minVersion);
    $current = floatval($currentVersion);
    
    if ($requested < $min) {
        return [
            'valid' => false,
            'error' => "API version $requestedVersion is deprecated. Minimum version: $minVersion"
        ];
    }
    
    if ($requested > $current) {
        return [
            'valid' => false,
            'error' => "API version $requestedVersion not available. Current version: $currentVersion"
        ];
    }
    
    return [
        'valid' => true,
        'version' => $requestedVersion
    ];
}

/**
 * Get API version from request
 * @return string
 */
function getRequestedAPIVersion() {
    // Check header first
    if (isset($_SERVER['HTTP_X_API_VERSION'])) {
        return $_SERVER['HTTP_X_API_VERSION'];
    }
    
    // Check query parameter
    if (isset($_GET['api_version'])) {
        return $_GET['api_version'];
    }
    
    // Check Accept header
    if (isset($_SERVER['HTTP_ACCEPT'])) {
        if (preg_match('/application\/vnd\.ghschool\.v(\d+\.?\d*)/', $_SERVER['HTTP_ACCEPT'], $matches)) {
            return $matches[1];
        }
    }
    
    return '1.0'; // Default version
}
