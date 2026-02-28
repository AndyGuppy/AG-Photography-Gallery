<?php
// NO AUTH - Just for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

$mediaId = $_GET['id'] ?? '52c2d831-7d55-4b04-8c8f-f36171ff4aa9';

echo "<!DOCTYPE html><html><head><title>Debug Edit Page</title></head><body>";
echo "<h1>Debug Edit Page (No Auth)</h1>";
echo "<p>Media ID: $mediaId</p>";

try {
    $db = Connection::getInstance();
    $metadataDb = new MetadataDatabase($db);
    
    $media = $metadataDb->getMediaById($mediaId);
    
    if (!$media) {
        echo "<p style='color:red;'>ERROR: Media not found!</p>";
        
        // Show available media
        $stmt = $db->query("SELECT id, common_name FROM media LIMIT 10");
        echo "<h2>Available Media:</h2><ul>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<li><a href='?id={$row['id']}'>{$row['common_name']}</a></li>";
        }
        echo "</ul>";
    } else {
        echo "<h2>Media Found!</h2>";
        echo "<p><strong>Common Name:</strong> {$media->commonName}</p>";
        echo "<p><strong>File Path:</strong> {$media->filePath}</p>";
        echo "<p><strong>Format:</strong> {$media->originalFormat}</p>";
        echo "<p><strong>Size:</strong> " . number_format($media->fileSizeBytes / 1024, 2) . " KB</p>";
        
        // Try to display image
        $imagePath = "../../{$media->filePath}";
        echo "<h2>Image Preview:</h2>";
        echo "<p>Image path: $imagePath</p>";
        
        if (file_exists($imagePath)) {
            echo "<p style='color:green;'>✓ File exists</p>";
            echo "<img src='$imagePath' style='max-width:500px;' />";
        } else {
            echo "<p style='color:red;'>✗ File does not exist at: $imagePath</p>";
            
            // Try alternative paths
            $alt1 = "../../public/admin/{$media->filePath}";
            $alt2 = "../{$media->filePath}";
            
            echo "<p>Trying alternative paths:</p>";
            echo "<p>Alt 1: $alt1 - " . (file_exists($alt1) ? "EXISTS" : "NOT FOUND") . "</p>";
            echo "<p>Alt 2: $alt2 - " . (file_exists($alt2) ? "EXISTS" : "NOT FOUND") . "</p>";
        }
        
        echo "<hr>";
        echo "<h2>Now try the real edit page:</h2>";
        echo "<p><a href='edit.php?id=$mediaId'>Go to Edit Page (requires login)</a></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>ERROR: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "</body></html>";
?>
