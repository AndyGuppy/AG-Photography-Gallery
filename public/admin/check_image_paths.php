<?php
require_once __DIR__ . '/../../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

echo "<h2>Image Path Debug</h2>";

$stmt = $db->query("SELECT id, common_name, file_path, thumbnail_path FROM media ORDER BY upload_timestamp DESC LIMIT 5");
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Database Paths:</h3>";
foreach ($images as $img) {
    echo "<hr>";
    echo "<strong>ID:</strong> " . htmlspecialchars($img['id']) . "<br>";
    echo "<strong>Name:</strong> " . htmlspecialchars($img['common_name']) . "<br>";
    echo "<strong>File Path:</strong> " . htmlspecialchars($img['file_path']) . "<br>";
    echo "<strong>Thumbnail Path:</strong> " . htmlspecialchars($img['thumbnail_path']) . "<br>";
    
    // Check if files exist
    $filePath = __DIR__ . '/../../' . $img['file_path'];
    $thumbPath = __DIR__ . '/../../' . $img['thumbnail_path'];
    
    echo "<strong>Full File Path:</strong> $filePath<br>";
    echo "<strong>File Exists:</strong> " . (file_exists($filePath) ? "✓ Yes" : "✗ No") . "<br>";
    
    echo "<strong>Full Thumb Path:</strong> $thumbPath<br>";
    echo "<strong>Thumb Exists:</strong> " . (file_exists($thumbPath) ? "✓ Yes" : "✗ No") . "<br>";
    
    // Show what the URL should be
    echo "<strong>Correct URL from public/:</strong> ../" . htmlspecialchars($img['file_path']) . "<br>";
    echo "<strong>Current URL in gallery:</strong> " . htmlspecialchars($img['file_path']) . "<br>";
}

echo "<hr>";
echo "<h3>Directory Structure:</h3>";
echo "<strong>Current script:</strong> " . __FILE__ . "<br>";
echo "<strong>Uploads folder:</strong> " . realpath(__DIR__ . '/../../uploads/media') . "<br>";

if (is_dir(__DIR__ . '/../../uploads/media')) {
    echo "<h3>Files in uploads/media:</h3>";
    $folders = scandir(__DIR__ . '/../../uploads/media');
    foreach ($folders as $folder) {
        if ($folder !== '.' && $folder !== '..' && $folder !== '.gitkeep') {
            echo "<strong>Folder:</strong> $folder<br>";
            $folderPath = __DIR__ . '/../../uploads/media/' . $folder;
            if (is_dir($folderPath)) {
                $files = scandir($folderPath);
                foreach ($files as $file) {
                    if ($file !== '.' && $file !== '..') {
                        echo "&nbsp;&nbsp;- $file<br>";
                    }
                }
            }
        }
    }
}
?>
