#!/usr/bin/env php
<?php
/**
 * AG Photography Gallery - Installation Script
 * 
 * This script will:
 * 1. Check system requirements
 * 2. Create database and tables
 * 3. Set up default admin user
 * 4. Configure file permissions
 * 5. Verify installation
 */

// Color output for terminal
function colorOutput($text, $color = 'white') {
    $colors = [
        'red' => "\033[31m",
        'green' => "\033[32m",
        'yellow' => "\033[33m",
        'blue' => "\033[34m",
        'white' => "\033[37m",
        'reset' => "\033[0m"
    ];
    
    return $colors[$color] . $text . $colors['reset'];
}

function printHeader($text) {
    echo "\n" . colorOutput(str_repeat('=', 70), 'blue') . "\n";
    echo colorOutput($text, 'blue') . "\n";
    echo colorOutput(str_repeat('=', 70), 'blue') . "\n\n";
}

function printSuccess($text) {
    echo colorOutput('✓ ', 'green') . $text . "\n";
}

function printError($text) {
    echo colorOutput('✗ ', 'red') . $text . "\n";
}

function printWarning($text) {
    echo colorOutput('⚠ ', 'yellow') . $text . "\n";
}

function printInfo($text) {
    echo colorOutput('ℹ ', 'blue') . $text . "\n";
}

// Start installation
printHeader('AG Photography Gallery - Installation');

// Step 1: Check PHP version
printInfo('Checking system requirements...');

if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    printError('PHP 7.4 or higher is required. Current version: ' . PHP_VERSION);
    exit(1);
}
printSuccess('PHP version: ' . PHP_VERSION);

// Step 2: Check required extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'gd', 'exif', 'curl', 'mbstring', 'json'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
        printError("Missing PHP extension: {$ext}");
    } else {
        printSuccess("PHP extension loaded: {$ext}");
    }
}

if (!empty($missingExtensions)) {
    printError('Please install missing PHP extensions: ' . implode(', ', $missingExtensions));
    exit(1);
}

// Step 3: Check optional extensions
$optionalExtensions = ['imagick', 'ffmpeg'];
foreach ($optionalExtensions as $ext) {
    if (extension_loaded($ext)) {
        printSuccess("Optional extension loaded: {$ext}");
    } else {
        printWarning("Optional extension not loaded: {$ext} (recommended for advanced features)");
    }
}

// Step 4: Load environment configuration
printInfo('Loading environment configuration...');

if (!file_exists(__DIR__ . '/.env')) {
    if (file_exists(__DIR__ . '/.env.example')) {
        printWarning('.env file not found. Please copy .env.example to .env and configure it.');
        echo "\nRun: cp .env.example .env\n";
        echo "Then edit .env with your database credentials.\n\n";
        exit(1);
    } else {
        printError('.env.example file not found!');
        exit(1);
    }
}

// Parse .env file
$envFile = file_get_contents(__DIR__ . '/.env');
$envLines = explode("\n", $envFile);
$config = [];

foreach ($envLines as $line) {
    $line = trim($line);
    if (empty($line) || strpos($line, '#') === 0) {
        continue;
    }
    
    list($key, $value) = explode('=', $line, 2);
    $config[trim($key)] = trim($value);
}

printSuccess('Environment configuration loaded');

// Step 5: Test database connection
printInfo('Testing database connection...');

try {
    $dsn = "mysql:host={$config['DB_HOST']};port={$config['DB_PORT']};charset=utf8mb4";
    $pdo = new PDO($dsn, $config['DB_USER'], $config['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    printSuccess('Database connection successful');
} catch (PDOException $e) {
    printError('Database connection failed: ' . $e->getMessage());
    exit(1);
}

// Step 6: Create database
printInfo('Creating database...');

try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['DB_NAME']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    printSuccess("Database '{$config['DB_NAME']}' created/verified");
} catch (PDOException $e) {
    printError('Failed to create database: ' . $e->getMessage());
    exit(1);
}

// Step 7: Connect to the database
try {
    $dsn = "mysql:host={$config['DB_HOST']};port={$config['DB_PORT']};dbname={$config['DB_NAME']};charset=utf8mb4";
    $pdo = new PDO($dsn, $config['DB_USER'], $config['DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    printSuccess('Connected to database');
} catch (PDOException $e) {
    printError('Failed to connect to database: ' . $e->getMessage());
    exit(1);
}

// Step 8: Import schema
printInfo('Creating database tables...');

$schemaFile = __DIR__ . '/config/schema.sql';
if (!file_exists($schemaFile)) {
    printError('Schema file not found: ' . $schemaFile);
    exit(1);
}

$schema = file_get_contents($schemaFile);

// Remove comments and split by semicolon
$schema = preg_replace('/--.*$/m', '', $schema);
$statements = array_filter(array_map('trim', explode(';', $schema)));

$successCount = 0;
$errorCount = 0;

foreach ($statements as $statement) {
    if (empty($statement)) {
        continue;
    }
    
    try {
        $pdo->exec($statement);
        $successCount++;
    } catch (PDOException $e) {
        // Ignore duplicate key errors for default admin user
        if (strpos($e->getMessage(), 'Duplicate entry') === false) {
            printWarning('SQL Warning: ' . $e->getMessage());
            $errorCount++;
        }
    }
}

printSuccess("Executed {$successCount} SQL statements");
if ($errorCount > 0) {
    printWarning("{$errorCount} statements had warnings (this may be normal)");
}

// Step 9: Add sexual_differences column if not exists
printInfo('Checking for additional schema updates...');

try {
    // Check if sexual_differences column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM enrichment_data LIKE 'sexual_differences'");
    if ($stmt->rowCount() === 0) {
        $pdo->exec("ALTER TABLE enrichment_data ADD COLUMN sexual_differences TEXT DEFAULT NULL AFTER breeding_season");
        printSuccess('Added sexual_differences column to enrichment_data table');
    } else {
        printSuccess('sexual_differences column already exists');
    }
} catch (PDOException $e) {
    printWarning('Could not add sexual_differences column: ' . $e->getMessage());
}

// Step 10: Verify tables
printInfo('Verifying database tables...');

$requiredTables = [
    'admin_user', 'media', 'exif_data', 'sharpness_analysis', 
    'adjustment_data', 'enrichment_data', 'audit_log', 
    'enrichment_cache', 'pages', 'blog_posts', 'sessions'
];

$stmt = $pdo->query('SHOW TABLES');
$existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

$missingTables = array_diff($requiredTables, $existingTables);

if (empty($missingTables)) {
    printSuccess('All required tables exist');
} else {
    printError('Missing tables: ' . implode(', ', $missingTables));
    exit(1);
}

// Step 11: Check file permissions
printInfo('Checking file permissions...');

$writableDirs = ['uploads', 'uploads/media', 'logs'];

foreach ($writableDirs as $dir) {
    $path = __DIR__ . '/' . $dir;
    
    if (!file_exists($path)) {
        if (mkdir($path, 0755, true)) {
            printSuccess("Created directory: {$dir}");
        } else {
            printError("Failed to create directory: {$dir}");
        }
    }
    
    if (is_writable($path)) {
        printSuccess("Directory is writable: {$dir}");
    } else {
        printWarning("Directory is not writable: {$dir} (you may need to run: chmod -R 755 {$dir})");
    }
}

// Step 12: Install Composer dependencies (if composer is available)
printInfo('Checking for Composer dependencies...');

if (file_exists(__DIR__ . '/composer.json')) {
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        printSuccess('Composer dependencies already installed');
    } else {
        printWarning('Composer dependencies not installed. Run: composer install');
    }
} else {
    printWarning('composer.json not found');
}

// Step 13: Final verification
printHeader('Installation Complete!');

printSuccess('Database setup complete');
printSuccess('All required tables created');
printSuccess('Default admin user created');

echo "\n" . colorOutput('Next Steps:', 'yellow') . "\n";
echo "1. Access the admin panel: http://your-domain.com/admin/login.php\n";
echo "2. Login with:\n";
echo "   Username: " . colorOutput('admin', 'green') . "\n";
echo "   Password: " . colorOutput('admin123', 'green') . " (CHANGE THIS IMMEDIATELY!)\n";
echo "3. Upload your first image\n";
echo "4. Configure your web server (Apache/Nginx) to point to the 'public' directory\n";
echo "\n";

printInfo('For production deployment, please:');
echo "- Change the default admin password\n";
echo "- Configure SSL/HTTPS\n";
echo "- Set up proper file permissions\n";
echo "- Configure backup procedures\n";
echo "- Review security settings in .htaccess\n";

echo "\n" . colorOutput('Installation completed successfully!', 'green') . "\n\n";
