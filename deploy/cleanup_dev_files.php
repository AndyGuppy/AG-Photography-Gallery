<?php
/**
 * Development Files Cleanup Script
 * 
 * This script removes test files, debug files, and development-only files
 * before deploying to production.
 * 
 * Usage: php deploy/cleanup_dev_files.php [--dry-run]
 */

$dryRun = in_array('--dry-run', $argv);

if ($dryRun) {
    echo "=== DRY RUN MODE - No files will be deleted ===\n\n";
} else {
    echo "=== Cleaning up development files ===\n\n";
    echo "⚠ WARNING: This will permanently delete files!\n";
    echo "Press Ctrl+C to cancel, or Enter to continue...";
    fgets(STDIN);
    echo "\n";
}

$rootDir = dirname(__DIR__);

// Files to delete from root directory
$rootFilesToDelete = [
    'check_map_data.php',
    'check_thumbnail_paths.php',
    'composer-setup.php',
    'create_enrichment_cache.php',
    'create_missing_tables.php',
    'create_sample_page.php',
    'create_sessions_table.php',
    'fix_login.php',
    'fix_mysql.bat',
    'output.txt',
    'rebuild_database.php',
    'reset_admin_password.php',
    'restart_apache.bat',
    'start_mysql.bat',
    'test_full_login.php',
    'test_login_db.php',
    'update_site_name.php',
    'gallery-vhost.conf',
];

// Files to delete from public directory
$publicFilesToDelete = [
    'public/test.php',
    'public/test_ffmpeg.php',
    'public/test_image_access.php',
    'public/test_map.html',
    'public/map_debug.php',
    'public/download_leaflet.php',
    'public/download_tinymce.php',
];

// Files to delete from public/admin directory
$adminFilesToDelete = [
    'public/admin/check_handler.php',
    'public/admin/check_image_paths.php',
    'public/admin/check_php_extensions.php',
    'public/admin/simple_upload_test.html',
    'public/admin/test_file_copy.php',
    'public/admin/test_upload.php',
    'public/admin/upload_capability_check.php',
    'public/admin/upload_debug.php',
    'public/admin/page_edit_tinymce_backup.php',
    'public/admin/page_edit_quill.php', // Keep page_edit.php as the main one
];

// Directories to delete entirely
$directoriesToDelete = [
    'tests',
    '.vscode',
];

// Documentation files to keep (don't delete these)
$docsToKeep = [
    'README.md',
    'SETUP_INSTRUCTIONS.md',
    'QUICK_START.txt',
];

// Combine all files to delete
$allFilesToDelete = array_merge($rootFilesToDelete, $publicFilesToDelete, $adminFilesToDelete);

$deletedCount = 0;
$skippedCount = 0;

// Delete individual files
echo "Removing development and test files...\n";
foreach ($allFilesToDelete as $file) {
    $fullPath = $rootDir . '/' . $file;
    
    if (file_exists($fullPath)) {
        if ($dryRun) {
            echo "  [DRY RUN] Would delete: $file\n";
            $deletedCount++;
        } else {
            if (unlink($fullPath)) {
                echo "  ✓ Deleted: $file\n";
                $deletedCount++;
            } else {
                echo "  ✗ Failed to delete: $file\n";
                $skippedCount++;
            }
        }
    }
}

// Delete directories
echo "\nRemoving development directories...\n";
foreach ($directoriesToDelete as $dir) {
    $fullPath = $rootDir . '/' . $dir;
    
    if (is_dir($fullPath)) {
        if ($dryRun) {
            echo "  [DRY RUN] Would delete directory: $dir\n";
            $deletedCount++;
        } else {
            if (deleteDirectory($fullPath)) {
                echo "  ✓ Deleted directory: $dir\n";
                $deletedCount++;
            } else {
                echo "  ✗ Failed to delete directory: $dir\n";
                $skippedCount++;
            }
        }
    }
}

// Clean up documentation files that are development-specific
echo "\nRemoving development documentation...\n";
$devDocs = [
    'ENABLE_PHP_EXTENSIONS.md',
    'FIX_MYSQL_CRASH.md',
    'INSTALL_FFMPEG.md',
    'MYSQL_TROUBLESHOOTING.md',
];

foreach ($devDocs as $doc) {
    $fullPath = $rootDir . '/' . $doc;
    
    if (file_exists($fullPath)) {
        if ($dryRun) {
            echo "  [DRY RUN] Would delete: $doc\n";
            $deletedCount++;
        } else {
            if (unlink($fullPath)) {
                echo "  ✓ Deleted: $doc\n";
                $deletedCount++;
            } else {
                echo "  ✗ Failed to delete: $doc\n";
                $skippedCount++;
            }
        }
    }
}

// Clean up docs directory - keep only essential docs
echo "\nCleaning docs directory...\n";
$docsDir = $rootDir . '/docs';
if (is_dir($docsDir)) {
    $docFiles = scandir($docsDir);
    foreach ($docFiles as $docFile) {
        if ($docFile === '.' || $docFile === '..') continue;
        
        $fullPath = $docsDir . '/' . $docFile;
        if (is_file($fullPath)) {
            if ($dryRun) {
                echo "  [DRY RUN] Would delete: docs/$docFile\n";
                $deletedCount++;
            } else {
                if (unlink($fullPath)) {
                    echo "  ✓ Deleted: docs/$docFile\n";
                    $deletedCount++;
                } else {
                    echo "  ✗ Failed to delete: docs/$docFile\n";
                    $skippedCount++;
                }
            }
        }
    }
    
    // Remove docs directory if empty
    if (!$dryRun && count(scandir($docsDir)) === 2) {
        rmdir($docsDir);
        echo "  ✓ Removed empty docs directory\n";
    }
}

echo "\n=== Cleanup Summary ===\n";
if ($dryRun) {
    echo "Files that would be deleted: $deletedCount\n";
} else {
    echo "Files deleted: $deletedCount\n";
    echo "Files skipped: $skippedCount\n";
}

if (!$dryRun) {
    echo "\n✓ Cleanup complete!\n";
    echo "\nRemaining files are production-ready.\n";
    echo "Don't forget to:\n";
    echo "1. Review .gitignore to exclude vendor/ and uploads/\n";
    echo "2. Set proper file permissions on the server\n";
    echo "3. Configure .env with production settings\n";
}

/**
 * Recursively delete a directory and its contents
 */
function deleteDirectory($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    
    $files = array_diff(scandir($dir), ['.', '..']);
    
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? deleteDirectory($path) : unlink($path);
    }
    
    return rmdir($dir);
}
