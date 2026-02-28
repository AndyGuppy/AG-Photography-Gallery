<?php
/**
 * Run RAW Conversion Property Tests
 * 
 * Tests the ImageConverter class functionality for RAW to JPEG conversion.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Converter\ImageConverter;

echo "=== RAW Conversion Property Tests ===\n\n";

$testFilesDir = sys_get_temp_dir() . '/image_gallery_raw_test_' . uniqid();
$allTestsPassed = true;

try {
    // Create test files directory
    if (!is_dir($testFilesDir)) {
        mkdir($testFilesDir, 0777, true);
    }
    
    $converter = new ImageConverter();
    
    // Test 1: Format Support Check
    echo "Test 1: Format Support Check\n";
    
    $supportedFormats = ['nef', 'cr2', 'arw', 'dng', 'raf', 'orf'];
    
    foreach ($supportedFormats as $format) {
        if ($converter->supportsFormat($format)) {
            echo "✓ Format supported: {$format}\n";
        } else {
            echo "✗ FAILED: Format not supported: {$format}\n";
            $allTestsPassed = false;
        }
    }
    echo "\n";
    
    // Test 2: Unsupported Format Rejection
    echo "Test 2: Unsupported Format Rejection\n";
    
    $unsupportedFormats = ['txt', 'pdf', 'doc', 'mp3'];
    
    foreach ($unsupportedFormats as $format) {
        if (!$converter->supportsFormat($format)) {
            echo "✓ Format correctly rejected: {$format}\n";
        } else {
            echo "✗ FAILED: Format incorrectly accepted: {$format}\n";
            $allTestsPassed = false;
        }
    }
    echo "\n";
    
    // Test 3: Non-existent File Handling
    echo "Test 3: Non-existent File Handling\n";
    
    $nonExistentFile = $testFilesDir . '/non_existent.nef';
    $outputPath = $testFilesDir . '/output.jpg';
    
    $result = $converter->convertToJpeg($nonExistentFile, $outputPath);
    
    if (!$result->success) {
        echo "✓ Conversion correctly fails for non-existent file\n";
    } else {
        echo "✗ FAILED: Conversion should fail for non-existent file\n";
        $allTestsPassed = false;
    }
    
    if ($result->errorMessage !== null) {
        echo "✓ Error message provided: {$result->errorMessage}\n";
    } else {
        echo "✗ FAILED: No error message provided\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test 4: Invalid RAW File Handling
    echo "Test 4: Invalid RAW File Handling\n";
    
    $invalidRawFile = $testFilesDir . '/invalid.nef';
    file_put_contents($invalidRawFile, 'This is not a valid RAW file');
    
    $outputPath = $testFilesDir . '/output2.jpg';
    $result = $converter->convertToJpeg($invalidRawFile, $outputPath);
    
    // Should detect format but fail conversion
    if (!$result->success) {
        echo "✓ Conversion correctly fails for invalid RAW file\n";
    } else {
        echo "✗ FAILED: Conversion should fail for invalid RAW file\n";
        $allTestsPassed = false;
    }
    
    if ($result->errorMessage !== null) {
        echo "✓ Error message provided for invalid file\n";
    } else {
        echo "✗ FAILED: No error message for invalid file\n";
        $allTestsPassed = false;
    }
    
    unlink($invalidRawFile);
    echo "\n";
    
    // Test 5: ImageMagick Availability Check
    echo "Test 5: ImageMagick Availability Check\n";
    
    // Try to convert a mock RAW file
    $mockRawFile = $testFilesDir . '/mock.cr2';
    file_put_contents($mockRawFile, 'Mock RAW data');
    
    $outputPath = $testFilesDir . '/output3.jpg';
    $result = $converter->convertToJpeg($mockRawFile, $outputPath);
    
    if ($result->success) {
        echo "✓ ImageMagick is available and conversion succeeded\n";
        
        // Check output file exists
        if (file_exists($outputPath)) {
            echo "✓ Output JPEG file created\n";
            unlink($outputPath);
        } else {
            echo "✗ FAILED: Output file not created\n";
            $allTestsPassed = false;
        }
    } else {
        echo "⚠ ImageMagick may not be available: {$result->errorMessage}\n";
        echo "  (This is expected if ImageMagick is not installed)\n";
    }
    
    unlink($mockRawFile);
    echo "\n";
    
    // Test 6: Format Detection
    echo "Test 6: Format Detection\n";
    
    $testFormats = [
        'test.nef' => 'nef',
        'test.cr2' => 'cr2',
        'test.arw' => 'arw',
        'test.dng' => 'dng',
    ];
    
    foreach ($testFormats as $filename => $expectedFormat) {
        $testFile = $testFilesDir . '/' . $filename;
        file_put_contents($testFile, 'Mock RAW data');
        
        $outputPath = $testFilesDir . '/output_' . $expectedFormat . '.jpg';
        $result = $converter->convertToJpeg($testFile, $outputPath);
        
        if ($result->originalFormat === $expectedFormat) {
            echo "✓ Format correctly detected: {$expectedFormat}\n";
        } else {
            echo "✗ FAILED: Format detection mismatch (expected: {$expectedFormat}, got: {$result->originalFormat})\n";
            $allTestsPassed = false;
        }
        
        unlink($testFile);
        if (file_exists($outputPath)) {
            unlink($outputPath);
        }
    }
    echo "\n";
    
    // Test 7: Graceful Failure Handling
    echo "Test 7: Graceful Failure Handling\n";
    
    $corruptedFile = $testFilesDir . '/corrupted.orf';
    file_put_contents($corruptedFile, str_repeat('X', 1000));
    
    $outputPath = $testFilesDir . '/output_corrupted.jpg';
    
    try {
        $result = $converter->convertToJpeg($corruptedFile, $outputPath);
        
        // Should not throw exception
        echo "✓ Conversion does not throw exception on corrupted file\n";
        
        // Should return failure result
        if (!$result->success) {
            echo "✓ Conversion correctly reports failure\n";
        } else {
            echo "✗ FAILED: Conversion should report failure for corrupted file\n";
            $allTestsPassed = false;
        }
        
    } catch (Exception $e) {
        echo "✗ FAILED: Exception thrown: " . $e->getMessage() . "\n";
        $allTestsPassed = false;
    }
    
    unlink($corruptedFile);
    if (file_exists($outputPath)) {
        unlink($outputPath);
    }
    echo "\n";
    
    // Test 8: Supported Formats List
    echo "Test 8: Supported Formats List\n";
    
    $supportedFormats = $converter->getSupportedFormats();
    
    if (is_array($supportedFormats) && !empty($supportedFormats)) {
        echo "✓ Supported formats list returned\n";
        echo "  Formats: " . implode(', ', array_keys($supportedFormats)) . "\n";
    } else {
        echo "✗ FAILED: Supported formats list is empty or invalid\n";
        $allTestsPassed = false;
    }
    
    // Check that all expected formats are in the list
    $expectedFormats = ['nef', 'cr2', 'arw', 'dng', 'raf', 'orf'];
    $missingFormats = array_diff($expectedFormats, array_keys($supportedFormats));
    
    if (empty($missingFormats)) {
        echo "✓ All expected formats are supported\n";
    } else {
        echo "✗ FAILED: Missing formats: " . implode(', ', $missingFormats) . "\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    echo "=== Test Summary ===\n";
    if ($allTestsPassed) {
        echo "✓ ALL RAW CONVERSION PROPERTY TESTS PASSED\n";
    } else {
        echo "✗ SOME RAW CONVERSION PROPERTY TESTS FAILED\n";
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
            @unlink($path);
        }
        rmdir($testFilesDir);
    }
}

exit($allTestsPassed ? 0 : 1);
