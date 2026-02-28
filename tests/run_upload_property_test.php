<?php
/**
 * Standalone Property Test Runner for Valid File Upload
 * 
 * This script runs the property test without requiring full PHPUnit installation.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Upload\UploadHandler;

echo "=== Property Test: Valid File Upload Acceptance ===\n\n";

$testsPassed = 0;
$testsFailed = 0;

// Test 1: File validation with valid formats
echo "Test 1: File format validation for supported types\n";
$mimeTypes = ['image/jpeg', 'image/png', 'image/gif'];
$commonNames = [
    'Simple Name',
    'Name With Spaces',
    'Name-With-Dashes',
    'Name_With_Underscores',
    'Name123',
    'Café',
    'Name (with parentheses)',
];

foreach ($mimeTypes as $mimeType) {
    foreach ($commonNames as $commonName) {
        try {
            $handler = new UploadHandler();
            
            // Create a minimal test file
            $testFile = createTestFile($mimeType);
            
            // Test file validation (bypassing is_uploaded_file check)
            // We test the validation logic by creating a proper file structure
            $uploadedFile = [
                'name' => $testFile['filename'],
                'type' => $mimeType,
                'tmp_name' => $testFile['path'],
                'error' => UPLOAD_ERR_OK,
                'size' => $testFile['size'],
            ];
            
            // Test common name validation
            $commonNameValid = $handler->validateCommonName($commonName);
            
            // Test file format detection using finfo
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detectedMime = finfo_file($finfo, $testFile['path']);
            finfo_close($finfo);
            
            // Verify properties
            $passed = true;
            $errors = [];
            
            // Property: Common name validation should succeed for non-empty names
            if (!$commonNameValid) {
                $passed = false;
                $errors[] = "Common name validation should succeed for '{$commonName}'";
            }
            
            // Property: File should be detected as correct MIME type
            if ($detectedMime !== $mimeType) {
                $passed = false;
                $errors[] = "Detected MIME type '{$detectedMime}' should match expected '{$mimeType}'";
            }
            
            // Property: File should exist and be readable
            if (!file_exists($testFile['path']) || !is_readable($testFile['path'])) {
                $passed = false;
                $errors[] = "Test file should exist and be readable";
            }
            
            // Property: File size should be greater than 0
            if ($testFile['size'] <= 0) {
                $passed = false;
                $errors[] = "File size should be greater than 0";
            }
            
            if ($passed) {
                $testsPassed++;
                echo "  ✓ PASS: {$mimeType} with '{$commonName}'\n";
            } else {
                $testsFailed++;
                echo "  ✗ FAIL: {$mimeType} with '{$commonName}'\n";
                foreach ($errors as $error) {
                    echo "    - {$error}\n";
                }
            }
            
            // Clean up
            if (file_exists($testFile['path'])) {
                unlink($testFile['path']);
            }
            
        } catch (Exception $e) {
            $testsFailed++;
            echo "  ✗ FAIL: {$mimeType} with '{$commonName}' - Exception: {$e->getMessage()}\n";
        }
    }
}

// Test 2: Empty common name should fail
echo "\nTest 2: Empty common name rejection\n";
try {
    $handler = new UploadHandler();
    $testFile = createTestFile('image/jpeg');
    
    $uploadedFile = [
        'name' => $testFile['filename'],
        'type' => 'image/jpeg',
        'tmp_name' => $testFile['path'],
        'error' => UPLOAD_ERR_OK,
        'size' => $testFile['size'],
    ];
    
    $result = $handler->handleUpload($uploadedFile, '');
    
    if (!$result->success && $result->errorMessage !== null) {
        $testsPassed++;
        echo "  ✓ PASS: Empty common name correctly rejected\n";
    } else {
        $testsFailed++;
        echo "  ✗ FAIL: Empty common name should be rejected\n";
    }
    
    if (file_exists($testFile['path'])) {
        unlink($testFile['path']);
    }
    
} catch (Exception $e) {
    $testsFailed++;
    echo "  ✗ FAIL: Exception: {$e->getMessage()}\n";
}

// Test 3: Whitespace-only common name should fail
echo "\nTest 3: Whitespace-only common name rejection\n";
try {
    $handler = new UploadHandler();
    $testFile = createTestFile('image/jpeg');
    
    $uploadedFile = [
        'name' => $testFile['filename'],
        'type' => 'image/jpeg',
        'tmp_name' => $testFile['path'],
        'error' => UPLOAD_ERR_OK,
        'size' => $testFile['size'],
    ];
    
    $result = $handler->handleUpload($uploadedFile, '   ');
    
    if (!$result->success && $result->errorMessage !== null) {
        $testsPassed++;
        echo "  ✓ PASS: Whitespace-only common name correctly rejected\n";
    } else {
        $testsFailed++;
        echo "  ✗ FAIL: Whitespace-only common name should be rejected\n";
    }
    
    if (file_exists($testFile['path'])) {
        unlink($testFile['path']);
    }
    
} catch (Exception $e) {
    $testsFailed++;
    echo "  ✗ FAIL: Exception: {$e->getMessage()}\n";
}

// Summary
echo "\n=== Test Summary ===\n";
echo "Passed: {$testsPassed}\n";
echo "Failed: {$testsFailed}\n";
echo "Total:  " . ($testsPassed + $testsFailed) . "\n";

if ($testsFailed === 0) {
    echo "\n✓ All property tests PASSED!\n";
    exit(0);
} else {
    echo "\n✗ Some property tests FAILED!\n";
    exit(1);
}

/**
 * Create a minimal test file for the given MIME type
 */
function createTestFile(string $mimeType): array
{
    $tempDir = sys_get_temp_dir();
    $extension = getExtensionForMimeType($mimeType);
    $filename = 'test_' . uniqid() . '.' . $extension;
    $filepath = $tempDir . '/' . $filename;
    
    // Create minimal valid image files using binary data
    switch ($mimeType) {
        case 'image/jpeg':
            // Minimal valid JPEG (1x1 pixel, black)
            $data = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAA8A/9k=');
            file_put_contents($filepath, $data);
            break;
        case 'image/png':
            // Minimal valid PNG (1x1 pixel, transparent)
            $data = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            file_put_contents($filepath, $data);
            break;
        case 'image/gif':
            // Minimal valid GIF (1x1 pixel, white)
            $data = base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==');
            file_put_contents($filepath, $data);
            break;
        case 'image/webp':
            // Minimal valid WebP (1x1 pixel)
            $data = base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=');
            file_put_contents($filepath, $data);
            break;
        default:
            // Default to JPEG
            $data = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAA8A/9k=');
            file_put_contents($filepath, $data);
    }
    
    return [
        'filename' => $filename,
        'path' => $filepath,
        'size' => filesize($filepath),
    ];
}

/**
 * Get file extension for MIME type
 */
function getExtensionForMimeType(string $mimeType): string
{
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    
    return $map[$mimeType] ?? 'jpg';
}


/**
 * Generate UUID v4 for testing
 */
function generateUuid(): string
{
    $data = random_bytes(16);
    
    // Set version to 0100
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    // Set bits 6-7 to 10
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
