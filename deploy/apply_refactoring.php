<?php
/**
 * Apply Refactoring Script
 * 
 * This script creates utility classes to consolidate duplicate code.
 * Run this AFTER deployment to improve code quality.
 * 
 * Usage: php deploy/apply_refactoring.php [--dry-run]
 */

$dryRun = in_array('--dry-run', $argv);

if ($dryRun) {
    echo "=== DRY RUN MODE - No files will be created ===\n\n";
} else {
    echo "=== Applying Code Refactoring ===\n\n";
    echo "⚠ WARNING: This will create new files and modify existing code!\n";
    echo "Make sure you have a backup before proceeding.\n";
    echo "Press Ctrl+C to cancel, or Enter to continue...";
    fgets(STDIN);
    echo "\n";
}

$rootDir = dirname(__DIR__);
$utilitiesDir = $rootDir . '/src/Utilities';

// Step 1: Create Utilities directory
echo "Step 1: Creating Utilities directory...\n";
if (!$dryRun) {
    if (!is_dir($utilitiesDir)) {
        mkdir($utilitiesDir, 0755, true);
        echo "✓ Created: src/Utilities/\n";
    } else {
        echo "✓ Directory already exists\n";
    }
} else {
    echo "[DRY RUN] Would create: src/Utilities/\n";
}
echo "\n";

// Step 2: Create UuidGenerator utility
echo "Step 2: Creating UuidGenerator utility...\n";
$uuidGeneratorContent = <<<'PHP'
<?php
/**
 * UUID Generator Utility
 * 
 * Provides UUID v4 generation functionality.
 * Consolidates duplicate UUID generation code.
 */

namespace ImageGalleryCMS\Utilities;

class UuidGenerator
{
    /**
     * Generate a UUID v4
     * 
     * @return string UUID in format: xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx
     */
    public static function generate(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0xffff)
        );
    }
}

PHP;

$uuidGeneratorPath = $utilitiesDir . '/UuidGenerator.php';
if (!$dryRun) {
    file_put_contents($uuidGeneratorPath, $uuidGeneratorContent);
    echo "✓ Created: src/Utilities/UuidGenerator.php\n";
} else {
    echo "[DRY RUN] Would create: src/Utilities/UuidGenerator.php\n";
}
echo "\n";

// Step 3: Create ImageProcessingHelper utility
echo "Step 3: Creating ImageProcessingHelper utility...\n";
$imageHelperContent = <<<'PHP'
<?php
/**
 * Image Processing Helper Utility
 * 
 * Provides common image processing functionality.
 * Consolidates duplicate image processing code.
 */

namespace ImageGalleryCMS\Utilities;

class ImageProcessingHelper
{
    /**
     * Check if ImageMagick is available on the system
     * 
     * @return bool True if ImageMagick is available
     */
    public static function isImageMagickAvailable(): bool
    {
        static $available = null;
        
        if ($available === null) {
            $output = [];
            $returnVar = 0;
            exec('convert -version 2>&1', $output, $returnVar);
            $available = ($returnVar === 0);
        }
        
        return $available;
    }
    
    /**
     * Load an image using GD library
     * 
     * @param string $imagePath Path to the image file
     * @return resource|false GD image resource or false on failure
     */
    public static function loadImageWithGD(string $imagePath)
    {
        if (!file_exists($imagePath)) {
            return false;
        }
        
        $imageInfo = @getimagesize($imagePath);
        if ($imageInfo === false) {
            return false;
        }
        
        switch ($imageInfo[2]) {
            case IMAGETYPE_JPEG:
                return @imagecreatefromjpeg($imagePath);
            case IMAGETYPE_PNG:
                return @imagecreatefrompng($imagePath);
            case IMAGETYPE_GIF:
                return @imagecreatefromgif($imagePath);
            case IMAGETYPE_WEBP:
                if (function_exists('imagecreatefromwebp')) {
                    return @imagecreatefromwebp($imagePath);
                }
                return false;
            default:
                return false;
        }
    }
    
    /**
     * Get MIME type from image path
     * 
     * @param string $imagePath Path to the image file
     * @return string|false MIME type or false on failure
     */
    public static function getMimeType(string $imagePath)
    {
        if (!file_exists($imagePath)) {
            return false;
        }
        
        $imageInfo = @getimagesize($imagePath);
        return $imageInfo ? $imageInfo['mime'] : false;
    }
    
    /**
     * Get image dimensions
     * 
     * @param string $imagePath Path to the image file
     * @return array|false Array with 'width' and 'height' or false on failure
     */
    public static function getDimensions(string $imagePath)
    {
        if (!file_exists($imagePath)) {
            return false;
        }
        
        $imageInfo = @getimagesize($imagePath);
        if ($imageInfo === false) {
            return false;
        }
        
        return [
            'width' => $imageInfo[0],
            'height' => $imageInfo[1]
        ];
    }
}

PHP;

$imageHelperPath = $utilitiesDir . '/ImageProcessingHelper.php';
if (!$dryRun) {
    file_put_contents($imageHelperPath, $imageHelperContent);
    echo "✓ Created: src/Utilities/ImageProcessingHelper.php\n";
} else {
    echo "[DRY RUN] Would create: src/Utilities/ImageProcessingHelper.php\n";
}
echo "\n";

// Step 4: Create FileSystemHelper utility
echo "Step 4: Creating FileSystemHelper utility...\n";
$fileSystemHelperContent = <<<'PHP'
<?php
/**
 * File System Helper Utility
 * 
 * Provides common file system operations.
 */

namespace ImageGalleryCMS\Utilities;

class FileSystemHelper
{
    /**
     * Ensure a directory exists, create if it doesn't
     * 
     * @param string $path Directory path
     * @param int $permissions Directory permissions (default: 0755)
     * @return bool True on success
     */
    public static function ensureDirectoryExists(string $path, int $permissions = 0755): bool
    {
        if (is_dir($path)) {
            return true;
        }
        
        return mkdir($path, $permissions, true);
    }
    
    /**
     * Safely delete a file
     * 
     * @param string $path File path
     * @return bool True on success
     */
    public static function deleteFile(string $path): bool
    {
        if (!file_exists($path)) {
            return true;
        }
        
        if (!is_file($path)) {
            return false;
        }
        
        return unlink($path);
    }
    
    /**
     * Recursively delete a directory
     * 
     * @param string $path Directory path
     * @return bool True on success
     */
    public static function deleteDirectory(string $path): bool
    {
        if (!is_dir($path)) {
            return false;
        }
        
        $files = array_diff(scandir($path), ['.', '..']);
        
        foreach ($files as $file) {
            $filePath = $path . '/' . $file;
            is_dir($filePath) ? self::deleteDirectory($filePath) : unlink($filePath);
        }
        
        return rmdir($path);
    }
    
    /**
     * Get file size in bytes
     * 
     * @param string $path File path
     * @return int|false File size or false on failure
     */
    public static function getFileSize(string $path)
    {
        if (!file_exists($path)) {
            return false;
        }
        
        return filesize($path);
    }
    
    /**
     * Get human-readable file size
     * 
     * @param int $bytes File size in bytes
     * @return string Formatted file size
     */
    public static function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}

PHP;

$fileSystemHelperPath = $utilitiesDir . '/FileSystemHelper.php';
if (!$dryRun) {
    file_put_contents($fileSystemHelperPath, $fileSystemHelperContent);
    echo "✓ Created: src/Utilities/FileSystemHelper.php\n";
} else {
    echo "[DRY RUN] Would create: src/Utilities/FileSystemHelper.php\n";
}
echo "\n";

// Step 5: Generate migration instructions
echo "Step 5: Generating migration instructions...\n";
$migrationInstructions = <<<'TEXT'
# Code Migration Instructions

## Files Created
- src/Utilities/UuidGenerator.php
- src/Utilities/ImageProcessingHelper.php
- src/Utilities/FileSystemHelper.php

## Manual Updates Required

### 1. Update ImageStorage.php
Replace:
```php
private function generateUuid(): string
{
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', ...);
}
```

With:
```php
use ImageGalleryCMS\Utilities\UuidGenerator;

// In the method where UUID is needed:
$uuid = UuidGenerator::generate();
```

### 2. Update UploadHandler.php
Same as above - replace generateUuid() with UuidGenerator::generate()

### 3. Update ImageAdjuster.php
Replace:
```php
private function isImageMagickAvailable(): bool
{
    $output = [];
    $returnVar = 0;
    exec('convert -version 2>&1', $output, $returnVar);
    return $returnVar === 0;
}
```

With:
```php
use ImageGalleryCMS\Utilities\ImageProcessingHelper;

// In the method:
if (ImageProcessingHelper::isImageMagickAvailable()) {
    // ...
}
```

### 4. Update ImageEnhancer.php
Same as above for isImageMagickAvailable()

Replace:
```php
private function loadImageWithGD(string $imagePath)
{
    // ... existing code ...
}
```

With:
```php
use ImageGalleryCMS\Utilities\ImageProcessingHelper;

// In the method:
$image = ImageProcessingHelper::loadImageWithGD($imagePath);
```

### 5. Update SharpnessAnalyzer.php
Same as ImageEnhancer.php - update both methods

### 6. Remove admin_auth.php
Delete: src/Auth/admin_auth.php
Update all files that use requireAuth() to use SessionMiddleware instead

### 7. Update SessionMiddleware.php
Remove duplicate isAuthenticated() method
Call AuthenticationSystem::isAuthenticated() instead

## Testing After Migration
1. Test image upload
2. Test image editing
3. Test sharpness analysis
4. Test image adjustment
5. Test authentication
6. Run all property-based tests

## Rollback Plan
If issues occur:
1. Restore from backup
2. Or manually revert changes
3. Keep utility classes for future use

TEXT;

$migrationPath = $rootDir . '/deploy/MIGRATION_INSTRUCTIONS.txt';
if (!$dryRun) {
    file_put_contents($migrationPath, $migrationInstructions);
    echo "✓ Created: deploy/MIGRATION_INSTRUCTIONS.txt\n";
} else {
    echo "[DRY RUN] Would create: deploy/MIGRATION_INSTRUCTIONS.txt\n";
}
echo "\n";

// Summary
echo "=== Refactoring Complete ===\n\n";
if ($dryRun) {
    echo "This was a dry run. No files were created.\n";
    echo "Run without --dry-run to apply changes.\n";
} else {
    echo "Utility classes created successfully!\n\n";
    echo "Next steps:\n";
    echo "1. Review deploy/MIGRATION_INSTRUCTIONS.txt\n";
    echo "2. Update files to use new utility classes\n";
    echo "3. Test thoroughly before deployment\n";
    echo "4. Remove old duplicate methods after migration\n";
}
echo "\n";
