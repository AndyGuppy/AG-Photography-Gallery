<?php
/**
 * Test Database Setup Script
 * 
 * Creates the database and tables for testing.
 * Run this before running tests.
 */

echo "=== Database Setup ===\n\n";

// Load configuration
$config = require __DIR__ . '/../config/database.php';

try {
    // Connect without database to create it
    $dsn = sprintf(
        'mysql:host=%s;port=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['charset']
    );
    
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Create database
    echo "Creating database '{$config['database']}'...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['database']}` CHARACTER SET {$config['charset']} COLLATE {$config['collation']}");
    echo "Database created successfully.\n\n";
    
    // Use the database
    $pdo->exec("USE `{$config['database']}`");
    
    // Read and execute schema
    echo "Creating tables...\n";
    $schema = file_get_contents(__DIR__ . '/../config/schema.sql');
    
    // Remove comments
    $schema = preg_replace('/^--.*$/m', '', $schema);
    $schema = preg_replace('/\/\*.*?\*\//s', '', $schema);
    
    // Split by semicolon and execute each statement
    $statements = array_filter(
        array_map('trim', explode(';', $schema)),
        function($stmt) {
            return !empty($stmt) && strlen($stmt) > 5;
        }
    );
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                echo ".";
            } catch (PDOException $e) {
                echo "\nWarning: " . $e->getMessage() . "\n";
            }
        }
    }
    echo "\n";
    
    echo "Tables created successfully.\n\n";
    echo "Setup complete! You can now run tests.\n";
    echo "\nDefault admin credentials:\n";
    echo "Username: admin\n";
    echo "Password: admin123\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
