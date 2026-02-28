<?php
/**
 * Database Installation Script
 * 
 * This script creates the database structure and default admin user.
 * Run this on a fresh installation or to reset the database.
 * 
 * Usage: php deploy/install_database.php
 */

// Load environment variables from .env file if it exists
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($key, $value) = explode('=', $line, 2);
        putenv(trim($key) . '=' . trim($value));
    }
}

// Database configuration
$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$database = getenv('DB_NAME') ?: 'image_gallery_cms';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';

echo "=== Image Gallery CMS - Database Installation ===\n\n";
echo "Configuration:\n";
echo "  Host: $host:$port\n";
echo "  Database: $database\n";
echo "  User: $username\n\n";

try {
    // Connect to MySQL server (without database)
    echo "Connecting to MySQL server...\n";
    $dsn = "mysql:host=$host;port=$port;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "✓ Connected to MySQL server\n\n";
    
    // Create database if it doesn't exist
    echo "Creating database '$database'...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database created or already exists\n\n";
    
    // Connect to the specific database
    $pdo->exec("USE `$database`");
    
    // Read and execute schema
    echo "Loading schema from config/schema.sql...\n";
    $schemaPath = __DIR__ . '/../config/schema.sql';
    
    if (!file_exists($schemaPath)) {
        throw new Exception("Schema file not found at: $schemaPath");
    }
    
    $schema = file_get_contents($schemaPath);
    
    // Split into individual statements and execute
    $statements = array_filter(
        array_map('trim', explode(';', $schema)),
        function($stmt) {
            return !empty($stmt) && 
                   strpos($stmt, '--') !== 0 && 
                   strpos($stmt, 'CREATE DATABASE') === false &&
                   strpos($stmt, 'USE ') !== 0;
        }
    );
    
    $tableCount = 0;
    foreach ($statements as $statement) {
        if (stripos($statement, 'CREATE TABLE') !== false) {
            $tableCount++;
            // Extract table name for display
            preg_match('/CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?/i', $statement, $matches);
            $tableName = $matches[1] ?? 'unknown';
            echo "  Creating table: $tableName\n";
        }
        $pdo->exec($statement . ';');
    }
    
    echo "✓ Created $tableCount tables\n\n";
    
    // Verify tables were created
    echo "Verifying database structure...\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $expectedTables = [
        'admin_user', 'media', 'exif_data', 'sharpness_analysis',
        'adjustment_data', 'enrichment_data', 'audit_log', 'enrichment_cache',
        'pages', 'blog_posts', 'blog_categories', 'blog_post_categories',
        'blog_tags', 'blog_post_tags', 'sessions'
    ];
    
    $missingTables = array_diff($expectedTables, $tables);
    
    if (empty($missingTables)) {
        echo "✓ All " . count($expectedTables) . " tables created successfully\n\n";
    } else {
        echo "⚠ Warning: Missing tables: " . implode(', ', $missingTables) . "\n\n";
    }
    
    // Check if admin user exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin_user");
    $adminCount = $stmt->fetchColumn();
    
    if ($adminCount > 0) {
        echo "✓ Admin user already exists\n";
    } else {
        echo "⚠ No admin user found. Creating default admin...\n";
        echo "  Username: admin\n";
        echo "  Password: admin123\n";
        echo "  ⚠ IMPORTANT: Change this password immediately after first login!\n";
        
        $passwordHash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->exec("INSERT INTO admin_user (username, password_hash) VALUES ('admin', '$passwordHash')");
        echo "✓ Default admin user created\n";
    }
    
    echo "\n=== Installation Complete ===\n\n";
    echo "Next steps:\n";
    echo "1. Create uploads directory: mkdir -p public/admin/uploads/media\n";
    echo "2. Set permissions: chmod 755 public/admin/uploads\n";
    echo "3. Copy .env.example to .env and configure settings\n";
    echo "4. Access admin panel at: http://your-domain/public/admin/login.php\n";
    echo "5. Login with username 'admin' and password 'admin123'\n";
    echo "6. CHANGE THE DEFAULT PASSWORD IMMEDIATELY!\n\n";
    
} catch (PDOException $e) {
    echo "\n✗ Database Error: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "- MySQL server is running\n";
    echo "- Database credentials are correct in .env file\n";
    echo "- User has permission to create databases and tables\n";
    exit(1);
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
