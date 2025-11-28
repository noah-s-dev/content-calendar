<?php
// Application configuration for Content Calendar CMS

// Base URL configuration
// Set this to your project's base URL without trailing slash
// Example: 'http://localhost/content-calendar' or 'http://localhost/project_name'
// Leave empty to auto-detect from server variables
define('BASE_URL', '');

// Auto-detect base URL if not set
if (empty(BASE_URL)) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Remove port if it's 80, 443, or 8080 (common default ports)
    if (strpos($host, ':80') !== false) {
        $host = str_replace(':80', '', $host);
    } elseif (strpos($host, ':443') !== false) {
        $host = str_replace(':443', '', $host);
    } elseif (strpos($host, ':8080') !== false) {
        $host = str_replace(':8080', '', $host);
    }
    
    // Get the script directory (project folder path)
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    $scriptDir = str_replace('\\', '/', $scriptDir);
    
    // Build base URL with project directory
    $baseUrl = $protocol . '://' . $host . $scriptDir;
    $baseUrl = rtrim($baseUrl, '/');
    
    // Define the base URL
    if (!defined('APP_BASE_URL')) {
        define('APP_BASE_URL', $baseUrl);
    }
} else {
    define('APP_BASE_URL', rtrim(BASE_URL, '/'));
}

// Helper function to generate absolute URL
function baseUrl($path = '') {
    $path = ltrim($path, '/');
    return APP_BASE_URL . '/' . $path;
}

// Helper function for redirects
function redirect($path) {
    $url = baseUrl($path);
    header('Location: ' . $url);
    exit();
}
?>

