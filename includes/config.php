<?php
/**
 * STARK TECHNOLOGIES — Core Configuration
 * Brand: STARK TECHNOLOGIES | Store: STARK//HOME
 * Tagline: POWER THE FUTURE.
 */

// Start secure session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Environment & Error reporting (Development friendly for demo)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Log errors, don't break JSON/HTML rendering

// Site Meta Constants
define('APP_NAME', 'STARK TECHNOLOGIES');
define('APP_STORE', 'STARK//HOME');
define('APP_TAGLINE', 'POWER THE FUTURE.');
define('APP_SUBTAGLINE', 'SMART ELECTRIC LIVING.');
define('APP_VERSION', '2.6.0-PROD');

// Base URL calculation
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$dirName = str_replace('\\', '/', dirname($scriptName));
// Normalize base path for localhost subfolders
$baseDir = rtrim($dirName, '/');
if (str_ends_with($baseDir, '/admin') || str_ends_with($baseDir, '/api')) {
    $baseDir = dirname($baseDir);
}
$baseDir = rtrim($baseDir, '/');
define('BASE_URL', $protocol . $host . $baseDir);
define('BASE_PATH', dirname(__DIR__));

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'stark_technologies');
define('DB_USER', 'root');
define('DB_PASS', '');

// Currency Settings
define('CURRENCY_SYMBOL', '₹');
define('CURRENCY_CODE', 'INR');
define('FREE_DELIVERY_THRESHOLD', 1999.00);
define('STANDARD_DELIVERY_FEE', 99.00);
define('DEFAULT_ELECTRICITY_TARIFF', 8.00); // ₹8 per kWh standard residential

// Brand Colors
define('COLOR_LIME', '#ccff00');
define('COLOR_CYAN', '#00f0ff');
define('COLOR_PINK', '#ff007a');
define('COLOR_YELLOW', '#ffe600');
define('COLOR_VIOLET', '#a855f7');
define('COLOR_DARK', '#08080a');
