<?php
echo "<h2>File Copy Test</h2>";

// Test 1: Check current working directory
echo "<h3>1. Current Working Directory:</h3>";
echo getcwd() . "<br>";

// Test 2: Check if uploads folder exists from here
echo "<h3>2. Relative Path Check:</h3>";
$relativePath = 'uploads/media';
echo "Path: $relativePath<br>";
echo "Exists: " . (file_exists($relativePath) ? "✓ Yes" : "✗ No") . "<br>";
echo "Is Dir: " . (is_dir($relativePath) ? "✓ Yes" : "✗ No") . "<br>";
echo "Writable: " . (is_writable($relativePath) ? "✓ Yes" : "✗ No") . "<br>";

// Test 3: Check absolute path
echo "<h3>3. Absolute Path Check:</h3>";
$absolutePath = __DIR__ . '/../../uploads/media';
echo "Path: $absolutePath<br>";
echo "Real path: " . realpath($absolutePath) . "<br>";
echo "Exists: " . (file_exists($absolutePath) ? "✓ Yes" : "✗ No") . "<br>";
echo "Is Dir: " . (is_dir($absolutePath) ? "✓ Yes" : "✗ No") . "<br>";
echo "Writable: " . (is_writable($absolutePath) ? "✓ Yes" : "✗ No") . "<br>";

// Test 4: Try to create a test file
echo "<h3>4. Test File Creation:</h3>";
$testFolder = $absolutePath . '/test-folder';
if (!is_dir($testFolder)) {
    if (mkdir($testFolder, 0755, true)) {
        echo "✓ Created test folder: $testFolder<br>";
    } else {
        echo "✗ Failed to create test folder<br>";
    }
} else {
    echo "✓ Test folder already exists<br>";
}

$testFile = $testFolder . '/test.txt';
if (file_put_contents($testFile, 'test content')) {
    echo "✓ Created test file: $testFile<br>";
    echo "File exists: " . (file_exists($testFile) ? "✓ Yes" : "✗ No") . "<br>";
    
    // Clean up
    unlink($testFile);
    rmdir($testFolder);
    echo "✓ Cleaned up test files<br>";
} else {
    echo "✗ Failed to create test file<br>";
}

// Test 5: Check what ImageStorage would use
echo "<h3>5. ImageStorage Path:</h3>";
require_once __DIR__ . '/../../config/bootstrap.php';
$storage = new \ImageGalleryCMS\Storage\ImageStorage();
echo "Base path: " . $storage->getBasePath() . "<br>";
echo "From current dir, this resolves to: " . realpath($storage->getBasePath()) . "<br>";
?>
