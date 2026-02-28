<?php
/**
 * Setup Script
 * 
 * Run this script once to initialize the database schema.
 * Usage: php setup.php
 */

echo "Image Gallery CMS - Database Setup\n";
echo "===================================\n\n";

// Check if .env file exists
if (!file_exists(__DIR__ . '/.env')) {
    echo "⚠️  Warning: .env file not found. Using default configuration.\n";
    echo "   Copy .env.example to .env and configure your database settings.\n\n";
}

// Load configuration
$config = require __DIR__ . '/config/database.php';

echo "Database Configuration:\n";
echo "  Host: {$config['host']}\n";
echo "  Port: {$config['port']}\n";
echo "  Database: {$config['database']}\n";
echo "  Username: {$config['username']}\n\n";

// Read schema file
$schemaFile = __DIR__ . '/config/schema.sql';
if (!file_exists($schemaFile)) {
    die("❌ Error: schema.sql file not found at {$schemaFile}\n");
}

$schema = file_get_contents($schemaFile);

try {
    // Connect to MySQL server (without database)
    $dsn = sprintf(
        'mysql:host=%s;port=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['charset']
    );
    
    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✓ Connected to MySQL server\n";
    
    // Create database if it doesn't exist
    $dbName = $config['database'];
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '{$dbName}' created or already exists\n";
    
    // Select database
    $pdo->exec("USE `{$dbName}`");
    
    // Execute schema
    $statements = array_filter(
        array_map('trim', explode(';', $schema)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^--/', $stmt);
        }
    );
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "✓ Database schema created successfully\n";
    
    // Verify tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "\n✓ Created " . count($tables) . " tables:\n";
    foreach ($tables as $table) {
        echo "  - {$table}\n";
    }
    
    echo "\n✅ Setup completed successfully!\n\n";
    echo "Default admin credentials:\n";
    echo "  Username: admin\n";
    echo "  Password: admin123\n";
    echo "  ⚠️  CHANGE THIS PASSWORD IMMEDIATELY!\n\n";
    
    echo "Next steps:\n";
    echo "  1. Configure your web server to point to the 'public' directory\n";
    echo "  2. Ensure 'uploads' directory is writable (chmod 755)\n";
    echo "  3. Access the admin panel at /admin/login.php\n";
    echo "  4. Change the default admin password\n\n";
    
} catch (PDOException $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "\nPlease check your database configuration in .env or config/database.php\n";
    exit(1);
}
