<?php
/**
 * Bootstrap File
 * 
 * Initializes the application by setting up autoloading,
 * error handling, and database connection.
 */

// Start output buffering to prevent header issues
if (!ob_get_level()) {
    ob_start();
}

// Start session with secure settings
@ini_set('session.cookie_httponly', 1);
@ini_set('session.cookie_samesite', 'Strict');
@ini_set('session.use_strict_mode', 1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Set timezone
date_default_timezone_set('UTC');

// Load autoloader
require_once __DIR__ . '/autoload.php';

// Load database configuration
$dbConfig = require __DIR__ . '/database.php';

// Initialize database connection (singleton pattern)
try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $dbConfig['host'],
        $dbConfig['port'],
        $dbConfig['database'],
        $dbConfig['charset']
    );
    
    $pdo = new PDO(
        $dsn,
        $dbConfig['username'],
        $dbConfig['password'],
        $dbConfig['options']
    );
    
    // Store PDO instance in global registry (simple approach for now)
    $GLOBALS['db'] = $pdo;
    
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    die('Database connection failed. Please check your configuration.');
}
