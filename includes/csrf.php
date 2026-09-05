<?php
/**
 * ZestFlow - CSRF Protection Module
 * 
 * Generates and validates cryptographic CSRF tokens to prevent
 * Cross-Site Request Forgery attacks.
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Generate or retrieve current CSRF token for the session
 */
function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Generate hidden HTML input element containing the CSRF token
 */
function csrf_field(): string {
    $token = get_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validate incoming POST CSRF token against session token
 */
function validate_csrf(): bool {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Enforce CSRF token verification, halting execution if invalid
 */
function require_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validate_csrf()) {
        http_response_code(403);
        die("Security validation failed: Invalid or expired CSRF token. Please refresh the page and try again.");
    }
}
