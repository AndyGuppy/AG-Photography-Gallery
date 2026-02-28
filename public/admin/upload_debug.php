<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Upload Debug</h2>";

// Test 1: Check if files are being received
echo "<h3>1. POST Data:</h3>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

echo "<h3>2. FILES Data:</h3>";
echo "<pre>";
print_r($_FILES);
echo "</pre>";

// Test 2: Check database connection
echo "<h3>3. Database Connection:</h3>";
try {
    require_once __DIR__ . '/../../config/bootstrap.php';
    echo "✓ Bootstrap loaded<br>";
    
    $db = \ImageGalleryCMS\Database\Connection::getInstance();
    echo "✓ Database connected<br>";
    
    $stmt = $db->query("SELECT COUNT(*) FROM media");
    $count = $stmt->fetchColumn();
    echo "✓ Media count: $count<br>";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

// Test 3: Check if classes can be loaded
echo "<h3>4. Class Loading:</h3>";
try {
    $handler = new \ImageGalleryCMS\Upload\UploadHandler();
    echo "✓ UploadHandler loaded<br>";
    
    $storage = new \ImageGalleryCMS\Storage\ImageStorage();
    echo "✓ ImageStorage loaded<br>";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

// Test 4: Check uploads folder permissions
echo "<h3>5. Uploads Folder:</h3>";
$uploadsPath = __DIR__ . '/../../uploads/media';
echo "Path: $uploadsPath<br>";
echo "Exists: " . (file_exists($uploadsPath) ? "✓ Yes" : "✗ No") . "<br>";
echo "Writable: " . (is_writable($uploadsPath) ? "✓ Yes" : "✗ No") . "<br>";

// Test 5: Check PHP settings
echo "<h3>6. PHP Upload Settings:</h3>";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
echo "max_execution_time: " . ini_get('max_execution_time') . "<br>";
echo "memory_limit: " . ini_get('memory_limit') . "<br>";
