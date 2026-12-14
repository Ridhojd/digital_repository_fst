<?php
/**
 * Configuration & Core Helpers
 * Digital Repository Fakultas Sains dan Teknologi (FST)
 * Modern PHP 8.x Architecture
 */

// Start output buffering early so redirect() works seamlessly anywhere
if (ob_get_level() === 0) {
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'documents' . DIRECTORY_SEPARATOR);
define('MAX_FILE_SIZE', 25 * 1024 * 1024); // 25 MB

// Auto-detect base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$rawScript = $_SERVER['SCRIPT_NAME'] ?? '';
$scriptDir = str_replace('\\', '/', dirname($rawScript));
if (preg_match('#^[a-zA-Z]:#', $scriptDir)) {
    // In CLI or odd environments, script dir may be physical path
    $scriptDir = '/digital_repository_fst';
}
$baseUrl = rtrim($protocol . $host . $scriptDir, '/');
$baseUrl = preg_replace('/(\/(views|includes|config|assets|uploads|database))$/', '', $baseUrl);
define('BASE_URL', $baseUrl);

/**
 * Generate full URL
 */
function url($path = '') {
    $path = ltrim($path, '/');
    return BASE_URL . ($path ? '/' . $path : '');
}

/**
 * Sanitize string input
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect helper
 */
function redirect($path) {
    $targetUrl = url($path);
    if (!headers_sent()) {
        header("Location: " . $targetUrl);
    } else {
        echo "<script>window.location.href = " . json_encode($targetUrl) . ";</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($targetUrl) . "'></noscript>";
    }
    exit;
}

/**
 * Flash message helper
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format bytes to human readable format (KB, MB, GB)
 */
function format_bytes($bytes, $precision = 2) {
    if ($bytes <= 0) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0777, true);
}
