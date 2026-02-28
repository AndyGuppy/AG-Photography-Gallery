<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

echo "Recent uploads:\n";
echo str_repeat("=", 80) . "\n";

$stmt = $db->query('SELECT id, common_name, media_type, original_format, file_path, thumbnail_path FROM media ORDER BY upload_timestamp DESC LIMIT 10');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']}\n";
    echo "Name: {$row['common_name']}\n";
    echo "Type: {$row['media_type']}\n";
    echo "Format: {$row['original_format']}\n";
    echo "Path: {$row['file_path']}\n";
    echo "Thumbnail: {$row['thumbnail_path']}\n";
    
    // Check if files exist
    $fullPath = __DIR__ . '/../' . $row['file_path'];
    $thumbPath = __DIR__ . '/../' . $row['thumbnail_path'];
    
    echo "File exists: " . (file_exists($fullPath) ? 'YES' : 'NO') . "\n";
    echo "Thumb exists: " . (file_exists($thumbPath) ? 'YES' : 'NO') . "\n";
    echo str_repeat("-", 80) . "\n";
}
