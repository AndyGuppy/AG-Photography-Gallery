<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

echo "<h1>Map Debug</h1>";

try {
    $db = Connection::getInstance();
    echo "<p>✓ Database connected</p>";
    
    // Get all media with GPS coordinates
    $stmt = $db->prepare("
        SELECT m.id, m.common_name, m.thumbnail_path, m.file_path,
               e.gps_latitude, e.gps_longitude
        FROM media m
        INNER JOIN exif_data e ON m.id = e.media_id
        WHERE e.gps_latitude IS NOT NULL 
          AND e.gps_longitude IS NOT NULL
          AND e.gps_latitude BETWEEN 49.9 AND 60.9
          AND e.gps_longitude BETWEEN -8.2 AND 1.8
    ");
    $stmt->execute();
    $geotaggedMedia = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>✓ Query executed</p>";
    echo "<p>Found " . count($geotaggedMedia) . " geotagged images</p>";
    
    if (count($geotaggedMedia) > 0) {
        echo "<h2>Geotagged Images:</h2>";
        echo "<pre>";
        print_r($geotaggedMedia);
        echo "</pre>";
        
        echo "<h2>JSON for JavaScript:</h2>";
        echo "<pre>";
        echo json_encode($geotaggedMedia, JSON_PRETTY_PRINT);
        echo "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
