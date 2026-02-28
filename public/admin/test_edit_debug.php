<?php
// Debug script to test edit.php functionality
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../../logs/php_error.log');

echo "<h1>Edit Page Debug</h1>";

try {
    echo "<p>1. Testing bootstrap...</p>";
    require_once __DIR__ . '/../../config/bootstrap.php';
    echo "<p>✓ Bootstrap loaded</p>";
    
    echo "<p>2. Testing auth...</p>";
    require_once __DIR__ . '/../../src/Auth/admin_auth.php';
    echo "<p>✓ Auth loaded</p>";
    
    echo "<p>3. Testing database connection...</p>";
    use ImageGalleryCMS\Database\Connection;
    $db = Connection::getInstance();
    echo "<p>✓ Database connected</p>";
    
    echo "<p>4. Testing MetadataDatabase...</p>";
    use ImageGalleryCMS\Database\MetadataDatabase;
    $metadataDb = new MetadataDatabase($db);
    echo "<p>✓ MetadataDatabase instantiated</p>";
    
    echo "<p>5. Testing media query...</p>";
    // Get first media ID from database
    $stmt = $db->query("SELECT id FROM media LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row) {
        $mediaId = $row['id'];
        echo "<p>Found media ID: " . htmlspecialchars($mediaId) . "</p>";
        
        echo "<p>6. Testing getMediaById...</p>";
        $media = $metadataDb->getMediaById($mediaId);
        
        if ($media) {
            echo "<p>✓ Media record retrieved</p>";
            echo "<pre>";
            echo "ID: " . htmlspecialchars($media->id) . "\n";
            echo "Common Name: " . htmlspecialchars($media->commonName) . "\n";
            echo "File Path: " . htmlspecialchars($media->filePath) . "\n";
            echo "</pre>";
            
            echo "<p>7. Testing metadata methods...</p>";
            $exifData = $metadataDb->getExifData($mediaId);
            echo "<p>EXIF Data: " . ($exifData ? "Found" : "Not found") . "</p>";
            
            $enrichmentData = $metadataDb->getEnrichmentData($mediaId);
            echo "<p>Enrichment Data: " . ($enrichmentData ? "Found" : "Not found") . "</p>";
            
            $sharpnessData = $metadataDb->getSharpnessAnalysis($mediaId);
            echo "<p>Sharpness Data: " . ($sharpnessData ? "Found" : "Not found") . "</p>";
            
            $adjustmentData = $metadataDb->getAdjustmentData($mediaId);
            echo "<p>Adjustment Data: " . ($adjustmentData ? "Found" : "Not found") . "</p>";
            
            echo "<p><strong>✓ All tests passed!</strong></p>";
            echo "<p><a href='edit.php?id=" . urlencode($mediaId) . "'>Try opening edit.php with this ID</a></p>";
        } else {
            echo "<p>✗ Media record not found</p>";
        }
    } else {
        echo "<p>✗ No media records in database</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
