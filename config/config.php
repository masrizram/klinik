<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'KPRJ Abdullah & Apotek Nabilah');
define('APP_URL', 'http://localhost/KPRJ');
define('TIMEZONE', 'Asia/Jakarta');
define('BASE_PATH', __DIR__ . '/..');

// Konfigurasi database (dipakai oleh modules/libraries/Database.php)
define('DB_HOST', 'localhost');
define('DB_NAME', 'klinik_gigi');
define('DB_USER', 'root');
define('DB_PASS', '');

date_default_timezone_set(TIMEZONE);

// Error reporting - Production safe
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Custom error handler for production
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return;
    }
    $logMessage = date('Y-m-d H:i:s') . " [$severity] $message in $file:$line" . PHP_EOL;
    error_log($logMessage, 3, __DIR__ . '/../logs/error.log');
    
    if (ini_get('display_errors')) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
});

// Include database class
require_once BASE_PATH . '/modules/libraries/Database.php';
require_once BASE_PATH . '/modules/libraries/Session.php';

// Include utility functions
require_once BASE_PATH . '/includes/functions.php';
?>