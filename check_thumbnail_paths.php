<?php
/**
 * Check Thumbnail Paths
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    
    $stmt = $db->query("
        SELECT id, common_name, file_path, thumbnail_path
        FROM media
        LIMIT 5
    ");
    $media = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Sample media items:\n\n";
    foreach ($media as $item) {
        echo "ID: {$item['id']}\n";
        echo "Name: {$item['common_name']}\n";
        echo "File Path: {$item['file_path']}\n";
        echo "Thumbnail Path: {$item['thumbnail_path']}\n";
        
        // Check if files exist
        $filePath = __DIR__ . '/' . $item['file_path'];
        $thumbPath = __DIR__ . '/' . $item['thumbnail_path'];
        
        echo "File exists: " . (file_exists($filePath) ? 'Yes' : 'No') . "\n";
        echo "Thumbnail exists: " . (file_exists($thumbPath) ? 'Yes' : 'No') . "\n";
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
