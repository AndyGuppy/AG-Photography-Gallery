<?php
/**
 * Check Map Data
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    echo "Database connected\n\n";
    
    // Check media table
    $stmt = $db->query("SELECT COUNT(*) as count FROM media");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total media items: " . $result['count'] . "\n";
    
    // Check exif_data table
    $stmt = $db->query("SELECT COUNT(*) as count FROM exif_data");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total EXIF records: " . $result['count'] . "\n";
    
    // Check geotagged images
    $stmt = $db->query("
        SELECT COUNT(*) as count 
        FROM exif_data 
        WHERE gps_latitude IS NOT NULL 
          AND gps_longitude IS NOT NULL
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Geotagged images: " . $result['count'] . "\n\n";
    
    // Show sample geotagged images
    $stmt = $db->query("
        SELECT m.common_name, e.gps_latitude, e.gps_longitude
        FROM media m
        INNER JOIN exif_data e ON m.id = e.media_id
        WHERE e.gps_latitude IS NOT NULL 
          AND e.gps_longitude IS NOT NULL
        LIMIT 5
    ");
    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($samples) > 0) {
        echo "Sample geotagged images:\n";
        foreach ($samples as $sample) {
            echo "- {$sample['common_name']}: ({$sample['gps_latitude']}, {$sample['gps_longitude']})\n";
        }
    } else {
        echo "No geotagged images found.\n";
        echo "\nThe map will show 'No Geotagged Images' message.\n";
        echo "Upload images with GPS EXIF data to see them on the map.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
