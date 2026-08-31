<?php
/**
 * STARK TECHNOLOGIES — Core Configuration
 * Brand: STARK TECHNOLOGIES | Store: STARK//HOME
 * Tagline: POWER THE FUTURE.
 */

// Force UTF-8 default charset
ini_set('default_charset', 'UTF-8');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

// Protocol Detection (Supports Reverse Proxies like Render, Cloudflare, Heroku, AWS, Nginx)
$isHttps = false;
if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
    $isHttps = true;
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
    $isHttps = true;
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
    $isHttps = true;
} elseif (!empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) === 'on') {
    $isHttps = true;
} elseif (!empty($_SERVER['REQUEST_SCHEME']) && strtolower($_SERVER['REQUEST_SCHEME']) === 'https') {
    $isHttps = true;
} elseif (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
    $isHttps = true;
} elseif (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains($_SERVER['HTTP_CF_VISITOR'], 'https')) {
    $isHttps = true;
}

// Start secure session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    if ($isHttps) {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

// Enable output buffering so header redirects work across all platforms
if (ob_get_level() === 0) {
    ob_start();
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

// Host & Base URL calculation
$protocol = $isHttps ? "https://" : "http://";
$rawHost = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
$hostParts = explode(',', $rawHost);
$host = trim($hostParts[0]);

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$dirName = str_replace('\\', '/', dirname($scriptName));
// Normalize base path for localhost subfolders vs domain root
$baseDir = rtrim($dirName, '/');
if (str_ends_with($baseDir, '/admin') || str_ends_with($baseDir, '/api')) {
    $baseDir = dirname($baseDir);
}
$baseDir = ($baseDir === '/' || $baseDir === '\\') ? '' : rtrim($baseDir, '/');

// Base URL calculation with environment variable override (e.g. Render RENDER_EXTERNAL_URL or BASE_URL)
$envBaseUrl = getenv('BASE_URL') ?: getenv('APP_URL') ?: getenv('RENDER_EXTERNAL_URL');
if ($envBaseUrl) {
    $configuredBase = rtrim($envBaseUrl, '/');
    if ($isHttps && str_starts_with($configuredBase, 'http://')) {
        $configuredBase = 'https://' . substr($configuredBase, 7);
    }
    define('BASE_URL', $configuredBase);
} else {
    define('BASE_URL', $protocol . $host . $baseDir);
}
define('BASE_PATH', dirname(__DIR__));

// Database Configuration with Cloud Environment Variables Support
$dbUrl = getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: getenv('JAWSDB_URL') ?: getenv('CLEARDB_DATABASE_URL');
if ($dbUrl) {
    $parsedDb = parse_url($dbUrl);
    $dbHost = $parsedDb['host'] ?? 'localhost';
    $dbPort = (string)($parsedDb['port'] ?? '3306');
    $dbName = ltrim($parsedDb['path'] ?? '', '/');
    $dbUser = $parsedDb['user'] ?? 'root';
    $dbPass = $parsedDb['pass'] ?? '';
} else {
    $dbHost = getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: getenv('MYSQL_HOST') ?: 'localhost';
    $dbPort = (string)(getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: getenv('MYSQL_PORT') ?: '3306');
    $dbName = getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: getenv('MYSQL_DATABASE') ?: 'stark_technologies';
    $dbUser = getenv('DB_USER') ?: getenv('MYSQLUSER') ?: getenv('MYSQL_USER') ?: 'root';
    $dbPass = getenv('DB_PASS') ?: getenv('DB_PASSWORD') ?: getenv('MYSQLPASSWORD') ?: getenv('MYSQL_PASSWORD') ?: '';
}
define('DB_HOST', $dbHost);
define('DB_PORT', $dbPort);
define('DB_NAME', $dbName);
define('DB_USER', $dbUser);
define('DB_PASS', $dbPass);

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
