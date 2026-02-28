<?php
/**
 * Database Rebuild Script
 * 
 * WARNING: This will DROP and recreate the entire database!
 * All existing data will be lost!
 */

echo "=== Image Gallery CMS - Database Rebuild ===\n\n";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'image_gallery_cms';

try {
    // Connect to MySQL (without selecting database)
    echo "Connecting to MySQL...\n";
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Connected to MySQL\n\n";
    
    // Drop database if exists
    echo "Dropping existing database (if exists)...\n";
    $pdo->exec("DROP DATABASE IF EXISTS `$database`");
    echo "✓ Database dropped\n\n";
    
    // Create database
    echo "Creating new database...\n";
    $pdo->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database created\n\n";
    
    // Select database
    $pdo->exec("USE `$database`");
    
    // Read schema file
    echo "Reading schema file...\n";
    $schemaFile = __DIR__ . '/config/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("Schema file not found: $schemaFile");
    }
    
    $schema = file_get_contents($schemaFile);
    echo "✓ Schema file loaded\n\n";
    
    // Execute schema
    echo "Creating tables...\n";
    $pdo->exec($schema);
    echo "✓ All tables created\n\n";
    
    // Verify tables
    echo "Verifying tables...\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Created tables:\n";
    foreach ($tables as $table) {
        echo "  - $table\n";
    }
    
    echo "\n✓ Database rebuild complete!\n\n";
    echo "Default admin credentials:\n";
    echo "  Username: admin\n";
    echo "  Password: admin123\n";
    echo "\n⚠️  IMPORTANT: Change the admin password after logging in!\n";
    
} catch (PDOException $e) {
    echo "\n✗ Database error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
