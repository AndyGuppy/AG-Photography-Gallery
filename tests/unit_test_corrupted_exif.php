<?php
/**
 * Unit Test for Corrupted EXIF Handling
 * 
 * Tests that corrupted EXIF data doesn't crash the system.
 * Validates: Requirements 2.5
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Exif\ExifExtractor;

echo "=== Unit Test: Corrupted EXIF Handling ===\n\n";

$testFilesDir = sys_get_temp_dir() . '/image_gallery_corrupted_exif_test_' . uniqid();
$allTestsPassed = true;

try {
    // Create test files directory
    if (!is_dir($testFilesDir)) {
        mkdir($testFilesDir, 0777, true);
    }
    
    $extractor = new ExifExtractor();
    
    // Test 1: Completely corrupted file
    echo "Test 1: Completely Corrupted File\n";
    $corruptedFile1 = $testFilesDir . '/corrupted1.jpg';
    file_put_contents($corruptedFile1, 'This is not a valid JPEG file at all');
    
    try {
        $exifData = $extractor->extractFromImage($corruptedFile1);
        
        if ($exifData !== null) {
            echo "✓ EXIF extraction does not crash on completely corrupted file\n";
        } else {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
        }
        
        // Check that all fields are null (no EXIF data extracted)
        if ($exifData->cameraMake === null && 
            $exifData->cameraModel === null && 
            $exifData->iso === null) {
            echo "✓ Corrupted file returns empty EXIF data\n";
        } else {
            echo "✗ FAILED: Expected null fields for corrupted file\n";
            $allTestsPassed = false;
        }
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    
    unlink($corruptedFile1);
    echo "\n";
    
    // Test 2: Partially corrupted JPEG (valid header, corrupted data)
    echo "Test 2: Partially Corrupted JPEG\n";
    $corruptedFile2 = $testFilesDir . '/corrupted2.jpg';
    
    // Create a JPEG with valid header but corrupted data
    $jpegHeader = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
    $corruptedData = str_repeat('X', 1000);
    file_put_contents($corruptedFile2, $jpegHeader . $corruptedData);
    
    try {
        $exifData = $extractor->extractFromImage($corruptedFile2);
        
        if ($exifData !== null) {
            echo "✓ EXIF extraction does not crash on partially corrupted JPEG\n";
        } else {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
        }
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    
    unlink($corruptedFile2);
    echo "\n";
    
    // Test 3: Empty file
    echo "Test 3: Empty File\n";
    $emptyFile = $testFilesDir . '/empty.jpg';
    file_put_contents($emptyFile, '');
    
    try {
        $exifData = $extractor->extractFromImage($emptyFile);
        
        if ($exifData !== null) {
            echo "✓ EXIF extraction does not crash on empty file\n";
        } else {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
        }
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    
    unlink($emptyFile);
    echo "\n";
    
    // Test 4: File with invalid EXIF markers
    echo "Test 4: File with Invalid EXIF Markers\n";
    $invalidExifFile = $testFilesDir . '/invalid_exif.jpg';
    
    // Create a minimal JPEG with invalid EXIF marker
    $jpegData = base64_decode(
        '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0a' .
        'HBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIy' .
        'MjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIA' .
        'AhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEB' .
        'AQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAA/9k='
    );
    
    // Append some invalid EXIF data
    $invalidExifData = "\xFF\xE1\x00\x10INVALID_EXIF_DATA";
    file_put_contents($invalidExifFile, $jpegData . $invalidExifData);
    
    try {
        $exifData = $extractor->extractFromImage($invalidExifFile);
        
        if ($exifData !== null) {
            echo "✓ EXIF extraction does not crash on file with invalid EXIF markers\n";
        } else {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
        }
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    
    unlink($invalidExifFile);
    echo "\n";
    
    // Test 5: File with truncated EXIF data
    echo "Test 5: File with Truncated EXIF Data\n";
    $truncatedFile = $testFilesDir . '/truncated.jpg';
    
    // Create a JPEG and truncate it
    $jpegData = base64_decode(
        '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0a' .
        'HBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIy' .
        'MjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIA' .
        'AhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEB' .
        'AQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAA/9k='
    );
    
    // Truncate the data
    $truncatedData = substr($jpegData, 0, (int)(strlen($jpegData) / 2));
    file_put_contents($truncatedFile, $truncatedData);
    
    try {
        $exifData = $extractor->extractFromImage($truncatedFile);
        
        if ($exifData !== null) {
            echo "✓ EXIF extraction does not crash on truncated file\n";
        } else {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
        }
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    
    unlink($truncatedFile);
    echo "\n";
    
    // Test 6: Non-existent file
    echo "Test 6: Non-existent File\n";
    $nonExistentFile = $testFilesDir . '/does_not_exist.jpg';
    
    try {
        $exifData = $extractor->extractFromImage($nonExistentFile);
        
        if ($exifData !== null) {
            echo "✓ EXIF extraction does not crash on non-existent file\n";
        } else {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
        }
        
        // Check that all fields are null
        if ($exifData->cameraMake === null && 
            $exifData->cameraModel === null && 
            $exifData->iso === null) {
            echo "✓ Non-existent file returns empty EXIF data\n";
        } else {
            echo "✗ FAILED: Expected null fields for non-existent file\n";
            $allTestsPassed = false;
        }
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test 7: File with permission issues (if possible)
    echo "Test 7: File with Permission Issues\n";
    $permissionFile = $testFilesDir . '/permission_test.jpg';
    
    // Create a minimal JPEG
    $jpegData = base64_decode(
        '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0a' .
        'HBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIy' .
        'MjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIA' .
        'AhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEB' .
        'AQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAA/9k='
    );
    file_put_contents($permissionFile, $jpegData);
    
    // Try to change permissions (may not work on all systems)
    @chmod($permissionFile, 0000);
    
    try {
        $exifData = $extractor->extractFromImage($permissionFile);
        
        if ($exifData !== null) {
            echo "✓ EXIF extraction does not crash on file with permission issues\n";
        } else {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
        }
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    
    // Restore permissions and delete
    @chmod($permissionFile, 0644);
    unlink($permissionFile);
    echo "\n";
    
    echo "=== Test Summary ===\n";
    if ($allTestsPassed) {
        echo "✓ ALL CORRUPTED EXIF HANDLING TESTS PASSED\n";
        echo "\nThe system handles corrupted EXIF data gracefully without crashing.\n";
    } else {
        echo "✗ SOME CORRUPTED EXIF HANDLING TESTS FAILED\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    $allTestsPassed = false;
} finally {
    // Clean up test files directory
    if (is_dir($testFilesDir)) {
        $files = array_diff(scandir($testFilesDir), ['.', '..']);
        foreach ($files as $file) {
            $path = $testFilesDir . '/' . $file;
            @chmod($path, 0644); // Ensure we can delete
            @unlink($path);
        }
        rmdir($testFilesDir);
    }
}

exit($allTestsPassed ? 0 : 1);
