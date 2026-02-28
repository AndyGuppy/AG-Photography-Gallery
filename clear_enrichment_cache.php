<?php
require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

try {
    // Clear all enrichment cache to force re-fetch with new fields
    $stmt = $db->prepare("DELETE FROM enrichment_cache");
    $stmt->execute();
    
    $deletedCount = $stmt->rowCount();
    
    echo "✓ Cleared {$deletedCount} cached enrichment entries\n";
    echo "✓ Species data will be re-fetched on next page view with sexual differences included\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
