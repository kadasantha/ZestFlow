<?php
/**
 * ZestFlow - Core Application Configuration
 * 
 * Defines global constants, session configurations, error handling,
 * and base environment settings.
 */

// Prevent direct script execution from command line or unsafe contexts if needed
if (session_status() === PHP_SESSION_NONE) {
    // Configure secure session cookie parameters
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    
    session_start();
}

// Environment and Error Reporting (Toggle display_errors for Development)
define('APP_ENV', 'development'); // 'development' or 'production'

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Application Details
define('APP_NAME', 'ZestFlow');
define('APP_TAGLINE', 'Online Sales Management & Repair Tracking System');
define('APP_VERSION', '1.0.0');

// Base URL detection (Dynamic resolution for XAMPP localhost and subdirectory deployment)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Automatically detect project folder path
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$projectRoot = '/ZestFlow';

// If running directly inside /ZestFlow directory under htdocs
if (strpos($scriptName, '/ZestFlow') !== false) {
    define('BASE_URL', $protocol . $host . '/ZestFlow');
} else {
    define('BASE_URL', $protocol . $host);
}

// Directory Paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'zestflow_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Default Currency & Localization
define('CURRENCY_SYMBOL', 'Rs. '); // Sri Lankan Rupees; amounts are stored in LKR
define('DEFAULT_TIMEZONE', 'America/Los_Angeles');

date_default_timezone_set(DEFAULT_TIMEZONE);
