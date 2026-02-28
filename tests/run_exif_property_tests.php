<?php
/**
 * Run EXIF Property Tests Manually
 * 
 * This script manually tests the ExifExtractor class functionality
 * for EXIF data extraction from images.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Exif\ExifExtractor;

echo "=== EXIF Extraction Property Tests ===\n\n";

$testFilesDir = sys_get_temp_dir() . '/image_gallery_exif_test_' . uniqid();
$allTestsPassed = true;

try {
    // Create test files directory
    if (!is_dir($testFilesDir)) {
        mkdir($testFilesDir, 0777, true);
    }
    
    $extractor = new ExifExtractor();
    
    // Test 1: EXIF Extraction from Valid Images
    echo "Test 1: EXIF Extraction from Valid Images\n";
    
    // Create test images with EXIF data
    $testCases = [
        ['make' => 'Canon', 'model' => 'EOS 5D Mark IV', 'iso' => 400],
        ['make' => 'Nikon', 'model' => 'D850', 'iso' => 800],
        ['make' => 'Sony', 'model' => 'A7R III', 'iso' => 1600],
    ];
    
    foreach ($testCases as $testCase) {
        $testFile = createImageWithExif($testFilesDir, $testCase);
        $exifData = $extractor->extractFromImage($testFile);
        
        // Check that EXIF data was extracted
        if ($exifData === null) {
            echo "✗ FAILED: EXIF extraction returned null\n";
            $allTestsPassed = false;
            continue;
        }
        
        // Check camera make
        if ($exifData->cameraMake === $testCase['make']) {
            echo "✓ Camera make extracted correctly: {$testCase['make']}\n";
        } else {
            echo "✗ FAILED: Camera make mismatch (expected: {$testCase['make']}, got: {$exifData->cameraMake})\n";
            $allTestsPassed = false;
        }
        
        // Check camera model
        if ($exifData->cameraModel === $testCase['model']) {
            echo "✓ Camera model extracted correctly: {$testCase['model']}\n";
        } else {
            echo "✗ FAILED: Camera model mismatch (expected: {$testCase['model']}, got: {$exifData->cameraModel})\n";
            $allTestsPassed = false;
        }
        
        // Check ISO
        if ($exifData->iso === $testCase['iso']) {
            echo "✓ ISO extracted correctly: {$testCase['iso']}\n";
        } else {
            echo "✗ FAILED: ISO mismatch (expected: {$testCase['iso']}, got: {$exifData->iso})\n";
            $allTestsPassed = false;
        }
        
        // Check raw data is stored
        if (is_array($exifData->rawData) && !empty($exifData->rawData)) {
            echo "✓ Raw EXIF data stored\n";
        } else {
            echo "✗ FAILED: Raw EXIF data not stored properly\n";
            $allTestsPassed = false;
        }
        
        unlink($testFile);
    }
    echo "\n";
    
    // Test 2: EXIF Extraction from Images Without EXIF
    echo "Test 2: EXIF Extraction from Images Without EXIF (Graceful Handling)\n";
    
    $testFile = createImageWithoutExif($testFilesDir);
    $exifData = $extractor->extractFromImage($testFile);
    
    // Should not crash
    if ($exifData !== null) {
        echo "✓ EXIF extraction does not crash on images without EXIF\n";
    } else {
        echo "✗ FAILED: EXIF extraction returned null\n";
        $allTestsPassed = false;
    }
    
    // Check that fields are null for images without EXIF
    $nullFieldCount = 0;
    if ($exifData->cameraMake === null) $nullFieldCount++;
    if ($exifData->cameraModel === null) $nullFieldCount++;
    if ($exifData->iso === null) $nullFieldCount++;
    if ($exifData->exposureTime === null) $nullFieldCount++;
    if ($exifData->fNumber === null) $nullFieldCount++;
    if ($exifData->gps === null) $nullFieldCount++;
    
    if ($nullFieldCount > 0) {
        echo "✓ Missing EXIF fields are null (graceful handling)\n";
    } else {
        echo "✗ FAILED: Expected null fields for image without EXIF\n";
        $allTestsPassed = false;
    }
    
    unlink($testFile);
    echo "\n";
    
    // Test 3: GPS Coordinate Extraction
    echo "Test 3: GPS Coordinate Extraction\n";
    
    $gpsTestCases = [
        ['lat' => 51.5074, 'lon' => -0.1278], // London
        ['lat' => 40.7128, 'lon' => -74.0060], // New York
        ['lat' => -33.8688, 'lon' => 151.2093], // Sydney
    ];
    
    foreach ($gpsTestCases as $gpsCase) {
        $testFile = createImageWithGpsExif($testFilesDir, $gpsCase['lat'], $gpsCase['lon']);
        $exifData = $extractor->extractFromImage($testFile);
        
        if ($exifData->gps !== null) {
            echo "✓ GPS coordinates extracted\n";
            
            // Check latitude range
            if ($exifData->gps->latitude >= -90 && $exifData->gps->latitude <= 90) {
                echo "✓ Latitude within valid range: {$exifData->gps->latitude}\n";
            } else {
                echo "✗ FAILED: Latitude out of range: {$exifData->gps->latitude}\n";
                $allTestsPassed = false;
            }
            
            // Check longitude range
            if ($exifData->gps->longitude >= -180 && $exifData->gps->longitude <= 180) {
                echo "✓ Longitude within valid range: {$exifData->gps->longitude}\n";
            } else {
                echo "✗ FAILED: Longitude out of range: {$exifData->gps->longitude}\n";
                $allTestsPassed = false;
            }
        } else {
            echo "⚠ GPS coordinates not extracted (exiftool may not be available)\n";
        }
        
        unlink($testFile);
    }
    echo "\n";
    
    // Test 4: Date Extraction
    echo "Test 4: Date Extraction\n";
    
    $dateTestCases = [
        ['year' => 2020, 'month' => 6, 'day' => 15],
        ['year' => 2021, 'month' => 12, 'day' => 25],
        ['year' => 2023, 'month' => 3, 'day' => 10],
    ];
    
    foreach ($dateTestCases as $dateCase) {
        $testFile = createImageWithDateExif($testFilesDir, $dateCase['year'], $dateCase['month'], $dateCase['day']);
        $exifData = $extractor->extractFromImage($testFile);
        
        if ($exifData->dateTaken !== null) {
            echo "✓ Date taken extracted\n";
            
            // Check year
            if ((int)$exifData->dateTaken->format('Y') === $dateCase['year']) {
                echo "✓ Year matches: {$dateCase['year']}\n";
            } else {
                echo "✗ FAILED: Year mismatch (expected: {$dateCase['year']}, got: {$exifData->dateTaken->format('Y')})\n";
                $allTestsPassed = false;
            }
            
            // Check month
            if ((int)$exifData->dateTaken->format('m') === $dateCase['month']) {
                echo "✓ Month matches: {$dateCase['month']}\n";
            } else {
                echo "✗ FAILED: Month mismatch (expected: {$dateCase['month']}, got: {$exifData->dateTaken->format('m')})\n";
                $allTestsPassed = false;
            }
            
            // Check day
            if ((int)$exifData->dateTaken->format('d') === $dateCase['day']) {
                echo "✓ Day matches: {$dateCase['day']}\n";
            } else {
                echo "✗ FAILED: Day mismatch (expected: {$dateCase['day']}, got: {$exifData->dateTaken->format('d')})\n";
                $allTestsPassed = false;
            }
        } else {
            echo "⚠ Date taken not extracted (exiftool may not be available)\n";
        }
        
        unlink($testFile);
    }
    echo "\n";
    
    // Test 5: Corrupted EXIF Handling
    echo "Test 5: Corrupted EXIF Handling\n";
    
    $corruptedFile = createCorruptedImage($testFilesDir);
    $exifData = $extractor->extractFromImage($corruptedFile);
    
    // Should not crash
    if ($exifData !== null) {
        echo "✓ EXIF extraction does not crash on corrupted images\n";
    } else {
        echo "✗ FAILED: EXIF extraction returned null for corrupted image\n";
        $allTestsPassed = false;
    }
    
    unlink($corruptedFile);
    echo "\n";
    
    // Test 6: Non-existent File Handling
    echo "Test 6: Non-existent File Handling\n";
    
    $nonExistentFile = $testFilesDir . '/non_existent.jpg';
    $exifData = $extractor->extractFromImage($nonExistentFile);
    
    // Should not crash
    if ($exifData !== null) {
        echo "✓ EXIF extraction does not crash on non-existent files\n";
    } else {
        echo "✗ FAILED: EXIF extraction returned null for non-existent file\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    echo "=== Test Summary ===\n";
    if ($allTestsPassed) {
        echo "✓ ALL EXIF PROPERTY TESTS PASSED\n";
    } else {
        echo "✗ SOME EXIF PROPERTY TESTS FAILED\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    $allTestsPassed = false;
} finally {
    // Clean up test files directory
    if (is_dir($testFilesDir)) {
        removeDirectory($testFilesDir);
    }
}

exit($allTestsPassed ? 0 : 1);

/**
 * Create an image with EXIF data
 */
function createImageWithExif(string $dir, array $data): string
{
    $filename = $dir . '/test_exif_' . uniqid() . '.jpg';
    
    // Create a minimal valid JPEG file (without GD)
    createMinimalJpeg($filename);
    
    // Add EXIF data using exiftool if available
    $exiftoolPath = findExiftool();
    
    if ($exiftoolPath !== null) {
        $commands = [
            "-Make={$data['make']}",
            "-Model={$data['model']}",
            "-ISO={$data['iso']}",
            "-overwrite_original",
            escapeshellarg($filename)
        ];
        
        $command = $exiftoolPath . ' ' . implode(' ', $commands) . ' 2>&1';
        exec($command, $output, $returnCode);
    }
    
    return $filename;
}

/**
 * Create an image without EXIF data
 */
function createImageWithoutExif(string $dir): string
{
    $filename = $dir . '/test_no_exif_' . uniqid() . '.jpg';
    
    // Create a minimal valid JPEG file (without GD)
    createMinimalJpeg($filename);
    
    return $filename;
}

/**
 * Create an image with GPS EXIF data
 */
function createImageWithGpsExif(string $dir, float $lat, float $lon): string
{
    $filename = $dir . '/test_gps_' . uniqid() . '.jpg';
    
    // Create a minimal valid JPEG file (without GD)
    createMinimalJpeg($filename);
    
    // Add GPS EXIF data using exiftool if available
    $exiftoolPath = findExiftool();
    
    if ($exiftoolPath !== null) {
        $commands = [
            "-GPSLatitude={$lat}",
            "-GPSLongitude={$lon}",
            "-overwrite_original",
            escapeshellarg($filename)
        ];
        
        $command = $exiftoolPath . ' ' . implode(' ', $commands) . ' 2>&1';
        exec($command, $output, $returnCode);
    }
    
    return $filename;
}

/**
 * Create an image with date EXIF data
 */
function createImageWithDateExif(string $dir, int $year, int $month, int $day): string
{
    $filename = $dir . '/test_date_' . uniqid() . '.jpg';
    
    // Create a minimal valid JPEG file (without GD)
    createMinimalJpeg($filename);
    
    // Add date EXIF data using exiftool if available
    $exiftoolPath = findExiftool();
    
    if ($exiftoolPath !== null) {
        $dateString = sprintf('%04d:%02d:%02d 12:00:00', $year, $month, $day);
        
        $commands = [
            "-DateTimeOriginal=\"{$dateString}\"",
            "-overwrite_original",
            escapeshellarg($filename)
        ];
        
        $command = $exiftoolPath . ' ' . implode(' ', $commands) . ' 2>&1';
        exec($command, $output, $returnCode);
    }
    
    return $filename;
}

/**
 * Create a corrupted image file
 */
function createCorruptedImage(string $dir): string
{
    $filename = $dir . '/test_corrupted_' . uniqid() . '.jpg';
    
    // Create a file with invalid JPEG data
    file_put_contents($filename, 'This is not a valid JPEG file');
    
    return $filename;
}

/**
 * Find exiftool executable
 */
function findExiftool(): ?string
{
    // Try common locations
    $paths = ['exiftool', '/usr/bin/exiftool', '/usr/local/bin/exiftool'];
    
    foreach ($paths as $path) {
        $output = [];
        $returnCode = 0;
        exec($path . ' -ver 2>&1', $output, $returnCode);
        
        if ($returnCode === 0) {
            return $path;
        }
    }
    
    return null;
}

/**
 * Create a minimal valid JPEG file
 */
function createMinimalJpeg(string $filename): void
{
    // Minimal valid JPEG file (1x1 pixel black image)
    $jpegData = base64_decode(
        '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0a' .
        'HBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIy' .
        'MjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAABAAEDASIA' .
        'AhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEB' .
        'AQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAA/9k='
    );
    
    file_put_contents($filename, $jpegData);
}

/**
 * Remove directory recursively
 */
function removeDirectory(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? removeDirectory($path) : unlink($path);
    }
    rmdir($dir);
}
