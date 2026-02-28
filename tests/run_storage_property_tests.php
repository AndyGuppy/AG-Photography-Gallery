<?php
/**
 * Run Storage Property Tests Manually
 * 
 * This script manually tests the ImageStorage class functionality
 * for common name sanitization, unique filename generation, and folder organization.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Storage\ImageStorage;

echo "=== Image Storage Property Tests ===\n\n";

$testStorageDir = sys_get_temp_dir() . '/image_gallery_storage_test_' . uniqid();
$allTestsPassed = true;

try {
    // Create test storage directory
    if (!is_dir($testStorageDir)) {
        mkdir($testStorageDir, 0777, true);
    }
    
    $storage = new ImageStorage($testStorageDir);
    
    // Test 1: Common Name Sanitization - Special Characters
    echo "Test 1: Common Name Sanitization - Special Characters\n";
    $testCases = [
        'Simple Name',
        'Name With Spaces',
        'Name-With-Dashes',
        'Name_With_Underscores',
        'Name (with parentheses)',
        'Name & Symbols!',
        'Name@Email.com',
        'Name#Hash$Dollar',
        'Café',
        'Über',
    ];
    
    foreach ($testCases as $commonName) {
        $testFile = createTestFile();
        $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
        
        if (!file_exists($storedPath)) {
            echo "✗ FAILED: File not stored for common name: $commonName\n";
            $allTestsPassed = false;
            continue;
        }
        
        // Extract folder name
        $pathParts = explode('/', str_replace('\\', '/', $storedPath));
        $folderName = $pathParts[count($pathParts) - 2];
        
        // Check folder name is lowercase
        if ($folderName !== strtolower($folderName)) {
            echo "✗ FAILED: Folder name not lowercase for: $commonName (got: $folderName)\n";
            $allTestsPassed = false;
        }
        
        // Check no spaces
        if (strpos($folderName, ' ') !== false) {
            echo "✗ FAILED: Folder name contains spaces for: $commonName (got: $folderName)\n";
            $allTestsPassed = false;
        }
        
        // Check only valid characters
        if (!preg_match('/^[a-z0-9\-_]+$/', $folderName)) {
            echo "✗ FAILED: Folder name contains invalid characters for: $commonName (got: $folderName)\n";
            $allTestsPassed = false;
        }
        
        // Check not empty
        if (empty($folderName)) {
            echo "✗ FAILED: Folder name is empty for: $commonName\n";
            $allTestsPassed = false;
        }
        
        unlink($testFile);
    }
    echo "✓ Common name sanitization tests completed\n\n";
    
    // Test 2: Unique Filename Generation
    echo "Test 2: Unique Filename Generation\n";
    $commonName = 'Test Image';
    $filenames = [];
    
    for ($i = 0; $i < 10; $i++) {
        $testFile = createTestFile();
        
        // Generate unique filename using the ImageStorage method
        $uniqueFilename = $storage->generateUniqueFilename('jpg');
        $storedPath = $storage->storeMedia($testFile, $commonName, $uniqueFilename);
        
        $filename = basename($storedPath);
        
        if (in_array($filename, $filenames)) {
            echo "✗ FAILED: Duplicate filename generated: $filename\n";
            $allTestsPassed = false;
        }
        
        $filenames[] = $filename;
        unlink($testFile);
        
        // Small delay to ensure timestamp uniqueness
        usleep(10000); // 10ms
    }
    
    if (count($filenames) === count(array_unique($filenames))) {
        echo "✓ All filenames are unique (generated " . count($filenames) . " unique filenames)\n";
    } else {
        echo "✗ FAILED: Some filenames are not unique\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test 3: Folder Organization
    echo "Test 3: Folder Organization\n";
    
    // Test 3a: Same common name uses same folder
    $commonName1 = 'Golden Gate Bridge';
    $testFile1 = createTestFile();
    $testFile2 = createTestFile();
    
    $storedPath1 = $storage->storeMedia($testFile1, $commonName1, 'test1.jpg');
    $storedPath2 = $storage->storeMedia($testFile2, $commonName1, 'test2.jpg');
    
    $folder1 = dirname($storedPath1);
    $folder2 = dirname($storedPath2);
    
    if ($folder1 === $folder2) {
        echo "✓ Same common name uses same folder\n";
    } else {
        echo "✗ FAILED: Same common name uses different folders\n";
        echo "  Folder 1: $folder1\n";
        echo "  Folder 2: $folder2\n";
        $allTestsPassed = false;
    }
    
    unlink($testFile1);
    unlink($testFile2);
    
    // Test 3b: Different common names use different folders
    $commonName2 = 'Eiffel Tower';
    $commonName3 = 'Big Ben';
    
    $testFile3 = createTestFile();
    $testFile4 = createTestFile();
    
    $storedPath3 = $storage->storeMedia($testFile3, $commonName2, 'test3.jpg');
    $storedPath4 = $storage->storeMedia($testFile4, $commonName3, 'test4.jpg');
    
    $folder3 = dirname($storedPath3);
    $folder4 = dirname($storedPath4);
    
    if ($folder3 !== $folder4) {
        echo "✓ Different common names use different folders\n";
    } else {
        echo "✗ FAILED: Different common names use same folder\n";
        $allTestsPassed = false;
    }
    
    unlink($testFile3);
    unlink($testFile4);
    
    // Test 3c: Folder structure follows pattern
    $testFile5 = createTestFile();
    $uniqueFilename5 = $storage->generateUniqueFilename('jpg');
    $storedPath5 = $storage->storeMedia($testFile5, 'Test Name', $uniqueFilename5);
    
    // Check that the path contains a sanitized folder name and the file
    $normalizedPath = str_replace('\\', '/', $storedPath5);
    $pathParts = explode('/', $normalizedPath);
    
    // Should have at least: base_dir/folder_name/filename.jpg
    if (count($pathParts) >= 2) {
        $folderName = $pathParts[count($pathParts) - 2];
        $filename = $pathParts[count($pathParts) - 1];
        
        // Check folder name is sanitized
        $folderValid = preg_match('/^[a-z0-9\-_]+$/', $folderName);
        // Check filename has UUID pattern
        $filenameValid = preg_match('/^[a-f0-9\-]+_\d+\.jpg$/', $filename);
        
        if ($folderValid && $filenameValid) {
            echo "✓ Folder structure follows expected pattern\n";
        } else {
            echo "✗ FAILED: Folder structure does not follow expected pattern\n";
            echo "  Folder: $folderName (valid: " . ($folderValid ? 'yes' : 'no') . ")\n";
            echo "  Filename: $filename (valid: " . ($filenameValid ? 'yes' : 'no') . ")\n";
            $allTestsPassed = false;
        }
    } else {
        echo "✗ FAILED: Path structure is invalid\n";
        echo "  Path: $normalizedPath\n";
        $allTestsPassed = false;
    }
    
    unlink($testFile5);
    echo "\n";
    
    // Test 4: Empty or Whitespace Common Names
    echo "Test 4: Empty or Whitespace Common Names\n";
    $emptyTestCases = ['', ' ', '   ', '!!!', '@@@'];
    
    foreach ($emptyTestCases as $emptyName) {
        $testFile = createTestFile();
        $storedPath = $storage->storeMedia($testFile, $emptyName, 'test.jpg');
        
        if (!file_exists($storedPath)) {
            echo "✗ FAILED: File not stored for empty/whitespace common name\n";
            $allTestsPassed = false;
            continue;
        }
        
        $pathParts = explode('/', str_replace('\\', '/', $storedPath));
        $folderName = $pathParts[count($pathParts) - 2];
        
        if (empty($folderName)) {
            echo "✗ FAILED: Folder name is empty (should use default)\n";
            $allTestsPassed = false;
        }
        
        if (!preg_match('/^[a-z0-9\-_]+$/', $folderName)) {
            echo "✗ FAILED: Folder name contains invalid characters for empty name (got: $folderName)\n";
            $allTestsPassed = false;
        }
        
        unlink($testFile);
    }
    echo "✓ Empty/whitespace common name tests completed\n\n";
    
    // Test 5: Consistency
    echo "Test 5: Sanitization Consistency\n";
    $testName = 'Test@Name#123';
    
    $testFile1 = createTestFile();
    $testFile2 = createTestFile();
    
    $storedPath1 = $storage->storeMedia($testFile1, $testName, 'test1.jpg');
    $storedPath2 = $storage->storeMedia($testFile2, $testName, 'test2.jpg');
    
    $pathParts1 = explode('/', str_replace('\\', '/', $storedPath1));
    $folderName1 = $pathParts1[count($pathParts1) - 2];
    
    $pathParts2 = explode('/', str_replace('\\', '/', $storedPath2));
    $folderName2 = $pathParts2[count($pathParts2) - 2];
    
    if ($folderName1 === $folderName2) {
        echo "✓ Same common name produces consistent folder name\n";
    } else {
        echo "✗ FAILED: Same common name produces different folder names\n";
        echo "  Folder 1: $folderName1\n";
        echo "  Folder 2: $folderName2\n";
        $allTestsPassed = false;
    }
    
    unlink($testFile1);
    unlink($testFile2);
    echo "\n";
    
    echo "=== Test Summary ===\n";
    if ($allTestsPassed) {
        echo "✓ ALL STORAGE PROPERTY TESTS PASSED\n";
    } else {
        echo "✗ SOME STORAGE PROPERTY TESTS FAILED\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    $allTestsPassed = false;
} finally {
    // Clean up test storage directory
    if (is_dir($testStorageDir)) {
        removeDirectory($testStorageDir);
    }
}

exit($allTestsPassed ? 0 : 1);

/**
 * Create a test file
 */
function createTestFile(): string
{
    $filename = sys_get_temp_dir() . '/test_' . uniqid() . '.jpg';
    
    // Create a simple file with some content (not a real JPEG, but sufficient for storage tests)
    file_put_contents($filename, 'test image content');
    
    return $filename;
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
