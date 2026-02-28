#!/usr/bin/env php
<?php
/**
 * Prepare AG Photography Gallery for GitHub
 * 
 * This script cleans up development files and prepares the project
 * for public GitHub repository.
 */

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

function printWarning($text) {
    echo colorOutput('⚠ ', 'yellow') . $text . "\n";
}

function printInfo($text) {
    echo colorOutput('ℹ ', 'blue') . $text . "\n";
}

printHeader('Prepare AG Photography Gallery for GitHub');

$baseDir = __DIR__;
$filesToRemove = [];
$dirsToRemove = [];

// Development and test files to remove
$patterns = [
    'test_*.php',
    '*_test.php',
    '*_debug.php',
    'check_*.php',
    'fix_*.php',
    'create_*.php',
    'rebuild_*.php',
    'reset_*.php',
    'update_*.php',
    'refetch_*.php',
    'save_*.php',
    'debug_*.php',
    'simple_*.html',
    'output.txt',
    '*.bat',
    'composer-setup.php',
    'composer.phar'
];

// Directories to remove
$dirsToRemove = [
    'dev-sandbox',
    '.vscode',
    '.kiro',
    'logs'
];

// Files to keep (exceptions)
$keepFiles = [
    'install.php',
    'prepare-for-github.php',
    'deploy/deploy_to_server.bat',
    'deploy/deploy_to_server.sh'
];

printInfo('Scanning for development files...');

// Find files matching patterns
foreach ($patterns as $pattern) {
    $files = glob($baseDir . '/' . $pattern);
    foreach ($files as $file) {
        $relativePath = str_replace($baseDir . '/', '', $file);
        if (!in_array($relativePath, $keepFiles)) {
            $filesToRemove[] = $file;
        }
    }
}

// Ask for confirmation
echo "\n" . colorOutput('Files to be removed:', 'yellow') . "\n";
foreach ($filesToRemove as $file) {
    echo "  - " . str_replace($baseDir . '/', '', $file) . "\n";
}

echo "\n" . colorOutput('Directories to be removed:', 'yellow') . "\n";
foreach ($dirsToRemove as $dir) {
    if (is_dir($baseDir . '/' . $dir)) {
        echo "  - " . $dir . "/\n";
    }
}

echo "\n" . colorOutput('Do you want to proceed? (yes/no): ', 'yellow');
$handle = fopen("php://stdin", "r");
$line = trim(fgets($handle));
fclose($handle);

if (strtolower($line) !== 'yes') {
    printWarning('Operation cancelled.');
    exit(0);
}

// Remove files
printInfo('Removing development files...');
$removedCount = 0;
foreach ($filesToRemove as $file) {
    if (file_exists($file) && unlink($file)) {
        $removedCount++;
    }
}
printSuccess("Removed {$removedCount} development files");

// Remove directories
printInfo('Removing development directories...');
$removedDirs = 0;
foreach ($dirsToRemove as $dir) {
    $fullPath = $baseDir . '/' . $dir;
    if (is_dir($fullPath)) {
        if (removeDirectory($fullPath)) {
            $removedDirs++;
            printSuccess("Removed directory: {$dir}/");
        } else {
            printWarning("Failed to remove directory: {$dir}/");
        }
    }
}

// Clean up empty directories
printInfo('Cleaning up empty directories...');
cleanEmptyDirectories($baseDir);

// Verify .env is not present
printInfo('Checking for sensitive files...');
if (file_exists($baseDir . '/.env')) {
    printWarning('.env file exists - this should NOT be committed to GitHub!');
    printWarning('Make sure .env is in .gitignore');
} else {
    printSuccess('.env file not present (good!)');
}

// Check .env.example exists
if (file_exists($baseDir . '/.env.example')) {
    printSuccess('.env.example exists');
} else {
    printWarning('.env.example not found - consider creating one');
}

// Verify uploads directory is empty
printInfo('Checking uploads directory...');
$uploadsDir = $baseDir . '/uploads/media';
if (is_dir($uploadsDir)) {
    $files = array_diff(scandir($uploadsDir), ['.', '..', '.gitkeep', '.htaccess']);
    if (empty($files)) {
        printSuccess('Uploads directory is clean');
    } else {
        printWarning('Uploads directory contains files - these will not be committed');
    }
}

// Create .gitkeep files if needed
printInfo('Creating .gitkeep files...');
$keepDirs = ['uploads', 'uploads/media', 'logs'];
foreach ($keepDirs as $dir) {
    $fullPath = $baseDir . '/' . $dir;
    if (!is_dir($fullPath)) {
        mkdir($fullPath, 0755, true);
    }
    $gitkeepFile = $fullPath . '/.gitkeep';
    if (!file_exists($gitkeepFile)) {
        touch($gitkeepFile);
        printSuccess("Created .gitkeep in {$dir}/");
    }
}

// Final checks
printHeader('Final Checks');

$checks = [
    'README.md exists' => file_exists($baseDir . '/README.md'),
    'LICENSE exists' => file_exists($baseDir . '/LICENSE'),
    'CHANGELOG.md exists' => file_exists($baseDir . '/CHANGELOG.md'),
    'CONTRIBUTING.md exists' => file_exists($baseDir . '/CONTRIBUTING.md'),
    '.gitignore exists' => file_exists($baseDir . '/.gitignore'),
    '.env.example exists' => file_exists($baseDir . '/.env.example'),
    'composer.json exists' => file_exists($baseDir . '/composer.json'),
    'install.php exists' => file_exists($baseDir . '/install.php'),
    '.env NOT present' => !file_exists($baseDir . '/.env')
];

foreach ($checks as $check => $passed) {
    if ($passed) {
        printSuccess($check);
    } else {
        printWarning($check . ' - FAILED');
    }
}

printHeader('Preparation Complete!');

echo colorOutput("\nNext Steps:\n", 'yellow');
echo "1. Review the changes\n";
echo "2. Initialize git repository: " . colorOutput('git init', 'green') . "\n";
echo "3. Add files: " . colorOutput('git add .', 'green') . "\n";
echo "4. Commit: " . colorOutput('git commit -m "Initial commit"', 'green') . "\n";
echo "5. Add remote: " . colorOutput('git remote add origin <your-repo-url>', 'green') . "\n";
echo "6. Push: " . colorOutput('git push -u origin main', 'green') . "\n";
echo "\n";

printWarning('IMPORTANT: Review .gitignore to ensure no sensitive data is committed!');
echo "\n";

/**
 * Recursively remove a directory
 */
function removeDirectory($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        if (is_dir($path)) {
            removeDirectory($path);
        } else {
            unlink($path);
        }
    }
    
    return rmdir($dir);
}

/**
 * Remove empty directories recursively
 */
function cleanEmptyDirectories($dir) {
    if (!is_dir($dir)) {
        return;
    }
    
    $files = array_diff(scandir($dir), ['.', '..']);
    
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        if (is_dir($path)) {
            cleanEmptyDirectories($path);
            
            // Check if directory is now empty
            $contents = array_diff(scandir($path), ['.', '..']);
            if (empty($contents)) {
                rmdir($path);
            }
        }
    }
}
