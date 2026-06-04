<?php
/**
 * Global Configuration Settings
 */

// Set error reporting for development (change for production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set timezone
date_default_timezone_set('Asia/Kolkata'); // Consistent with current local time (GMT+5:30)

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application Paths
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('SRC_PATH', ROOT_PATH . '/src');

// DB Credentials
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'company_comm_db');

// Security Configurations
define('SESSION_LOCKED_DURATION', 900); // 15 minutes lockout
define('FAILED_LOGINS_LIMIT', 5);      // lock account after 5 attempts
define('SESSION_EXPIRY_TIME', 1800);    // 30 minutes inactivity timeout

// Base URL helper
function base_url($path = '') {
    // Detect protocol
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $domainName = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Find subdirectory if not running on root
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $subDir = dirname($scriptName);
    
    // Normalize slashes
    $subDir = str_replace('\\', '/', $subDir);
    if ($subDir === '/') {
        $subDir = '';
    } else {
        // If subDir is within public/, strip it or adjust it
        if (strpos($subDir, '/public') !== false) {
            $subDir = str_replace('/public', '', $subDir);
        }
    }
    
    // Return base URL with public suffix if needed
    // Assuming we route through index.php
    $baseUrl = $protocol . $domainName . $subDir;
    return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
}

// PSR-4 Autoloader
spl_autoload_register(function ($class) {
    // Project-specific namespace prefix
    $prefix = 'App\\';
    $base_dir = SRC_PATH . '/';
    
    // Check if the class uses the namespace prefix
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // Fallback for classes without namespace prefix
        $file = $base_dir . str_replace('\\', '/', $class) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
        return;
    }
    
    // Get the relative class name
    $relative_class = substr($class, $len);
    
    // Replace the namespace prefix with the base directory, replace namespace
    // separators with directory separators in the relative class name, append
    // with .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    // If the file exists, require it
    if (file_exists($file)) {
        require_once $file;
    }
});

// Ensure upload directory exists
if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0777, true);
    // Create an .htaccess file in upload directory to prevent script execution
    $htaccess_content = "RemoveHandler .php .phtml .php3 .php4 .php5 .php6 .php7 .pl .py .jsp .asp .htm .html .sh .cgi\nOptions -ExecCGI\n";
    file_put_contents(UPLOAD_PATH . '/.htaccess', $htaccess_content);
}
