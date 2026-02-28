<?php
/**
 * Create Enrichment Cache Table
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    echo "Database connected\n\n";
    
    echo "Creating 'enrichment_cache' table...\n";
    $db->exec("
        CREATE TABLE IF NOT EXISTS enrichment_cache (
            id INT PRIMARY KEY AUTO_INCREMENT,
            common_name VARCHAR(255) UNIQUE NOT NULL,
            cached_data JSON NOT NULL,
            cached_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_common_name (common_name),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Created 'enrichment_cache' table\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
