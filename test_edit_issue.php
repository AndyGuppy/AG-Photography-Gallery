<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);
$mediaId = '52c2d831-7d55-4b04-8c8f-f36171ff4aa9';

echo "Testing media ID: $mediaId\n\n";

// Get media record
$media = $metadataDb->getMediaById($mediaId);

if (!$media) {
    echo "ERROR: Media not found!\n";
    echo "Checking if media exists in database...\n\n";
    
    // Check all media IDs
    $stmt = $db->query("SELECT media_id, common_name FROM media LIMIT 10");
    $allMedia = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Available media IDs:\n";
    foreach ($allMedia as $m) {
        echo "- {$m['media_id']}: {$m['common_name']}\n";
    }
} else {
    echo "SUCCESS: Media found!\n";
    echo "Common Name: {$media->commonName}\n";
    echo "File Path: {$media->filePath}\n";
    echo "Format: {$media->originalFormat}\n";
}
