<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);
$mediaId = $_GET['id'] ?? 'c7c795de-c00f-408f-9a65-89198c558972';

echo "<h2>Image Path Diagnostic</h2>";
echo "<p>Media ID: " . htmlspecialchars($mediaId) . "</p>";

$media = $metadataDb->getMediaById($mediaId);

if (!$media) {
    echo "<p style='color: red;'>ERROR: Media not found in database</p>";
    exit;
}

echo "<h3>Database Record:</h3>";
echo "<pre>";
echo "ID: " . htmlspecialchars($media->id) . "\n";
echo "Common Name: " . htmlspecialchars($media->commonName) . "\n";
echo "File Path: " . htmlspecialchars($media->filePath) . "\n";
echo "Thumbnail Path: " . htmlspecialchars($media->thumbnailPath) . "\n";
echo "</pre>";

// Check if files exist
$rootPath = dirname(__DIR__);
$fullFilePath = $rootPath . '/' . $media->filePath;
$fullThumbPath = $rootPath . '/' . $media->thumbnailPath;

echo "<h3>File System Check:</h3>";
echo "<p>Root Path: " . htmlspecialchars($rootPath) . "</p>";
echo "<p>Full File Path: " . htmlspecialchars($fullFilePath) . "</p>";
echo "<p>File Exists: " . (file_exists($fullFilePath) ? 'YES' : 'NO') . "</p>";
echo "<p>Full Thumb Path: " . htmlspecialchars($fullThumbPath) . "</p>";
echo "<p>Thumb Exists: " . (file_exists($fullThumbPath) ? 'YES' : 'NO') . "</p>";

// Test different path constructions
echo "<h3>Path Tests from public/media.php:</h3>";
$testPath1 = "../" . $media->filePath;
$testPath2 = "./" . $media->filePath;
$testPath3 = $media->filePath;

echo "<p>Test 1 (../{path}): " . htmlspecialchars($testPath1) . " - Exists: " . (file_exists(__DIR__ . '/' . $testPath1) ? 'YES' : 'NO') . "</p>";
echo "<p>Test 2 (./{path}): " . htmlspecialchars($testPath2) . " - Exists: " . (file_exists(__DIR__ . '/' . $testPath2) ? 'YES' : 'NO') . "</p>";
echo "<p>Test 3 ({path}): " . htmlspecialchars($testPath3) . " - Exists: " . (file_exists(__DIR__ . '/' . $testPath3) ? 'YES' : 'NO') . "</p>";

echo "<h3>Path Tests from public/admin/edit.php:</h3>";
$testPath4 = "../../" . $media->filePath;
echo "<p>Test 4 (../../{path}): " . htmlspecialchars($testPath4) . " - Exists: " . (file_exists(__DIR__ . '/admin/' . $testPath4) ? 'YES' : 'NO') . "</p>";

// Try to display the image
echo "<h3>Image Display Test:</h3>";
echo "<p>Using path: ../" . htmlspecialchars($media->filePath) . "</p>";
echo "<img src='../" . htmlspecialchars($media->filePath) . "' style='max-width: 400px; border: 2px solid red;' onerror='this.style.border=\"2px solid red\"; this.alt=\"FAILED TO LOAD\"'>";

echo "<h3>List uploads directory:</h3>";
$uploadsDir = $rootPath . '/uploads';
if (is_dir($uploadsDir)) {
    echo "<p>Uploads directory exists</p>";
    $files = scandir($uploadsDir);
    echo "<pre>";
    print_r(array_slice($files, 0, 10));
    echo "</pre>";
} else {
    echo "<p style='color: red;'>Uploads directory does not exist!</p>";
}
?>
