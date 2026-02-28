<?php
/**
 * Run Metadata Update Persistence Property Test
 * 
 * Property 23: Metadata update persistence
 * For any metadata update operation, changes should be immediately saved to the database.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

echo "=== Property 23: Metadata Update Persistence Test ===\n\n";

$allTestsPassed = true;
$testMediaIds = [];

try {
    $db = Connection::getInstance();
    $metadataDb = new MetadataDatabase($db);
    
    // Clean up any existing test data
    $db->exec("DELETE FROM media WHERE id LIKE 'test-update-%'");
    
    // Test Case 1: Update common name
    echo "Test 1: Update common name persistence\n";
    $mediaId1 = createTestMedia($db, 'original-name', 'image/jpeg', 5000000);
    $testMediaIds[] = $mediaId1;
    
    $metadataDb->updateMedia($mediaId1, ['common_name' => 'updated-name']);
    $media = $metadataDb->getMediaById($mediaId1);
    
    if ($media !== null && $media->commonName === 'updated-name') {
        echo "✓ Common name update persisted correctly\n";
    } else {
        echo "✗ FAILED: Common name update not persisted\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 2: Update EXIF data
    echo "Test 2: Update EXIF data persistence\n";
    $mediaId2 = createTestMedia($db, 'test-exif-update', 'image/jpeg', 3000000);
    $testMediaIds[] = $mediaId2;
    addExifData($db, $mediaId2);
    
    $metadataDb->updateExifData($mediaId2, [
        'camera_make' => 'Nikon',
        'camera_model' => 'D850',
        'iso' => 800
    ]);
    
    $exif = $metadataDb->getExifData($mediaId2);
    
    if ($exif !== null && $exif->cameraMake === 'Nikon' && $exif->cameraModel === 'D850' && $exif->iso === 800) {
        echo "✓ EXIF data update persisted correctly\n";
    } else {
        echo "✗ FAILED: EXIF data update not persisted\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 3: Update enrichment data
    echo "Test 3: Update enrichment data persistence\n";
    $mediaId3 = createTestMedia($db, 'test-enrichment-update', 'image/png', 2000000);
    $testMediaIds[] = $mediaId3;
    addEnrichmentData($db, $mediaId3);
    
    $metadataDb->updateEnrichmentData($mediaId3, [
        'description' => 'Updated description',
        'location' => 'Updated location'
    ]);
    
    $enrichment = $metadataDb->getEnrichmentData($mediaId3);
    
    if ($enrichment !== null && $enrichment->description === 'Updated description' && $enrichment->location === 'Updated location') {
        echo "✓ Enrichment data update persisted correctly\n";
    } else {
        echo "✗ FAILED: Enrichment data update not persisted\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 4: Update multiple fields at once
    echo "Test 4: Multiple field update persistence\n";
    $mediaId4 = createTestMedia($db, 'test-multi-update', 'image/gif', 1500000);
    $testMediaIds[] = $mediaId4;
    
    $metadataDb->updateMedia($mediaId4, [
        'common_name' => 'multi-updated',
        'use_sharpened' => true
    ]);
    
    $media = $metadataDb->getMediaById($mediaId4);
    
    if ($media !== null && $media->commonName === 'multi-updated' && $media->useSharpened === true) {
        echo "✓ Multiple field update persisted correctly\n";
    } else {
        echo "✗ FAILED: Multiple field update not persisted\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 5: Update persistence after transaction
    echo "Test 5: Update persistence after transaction\n";
    $mediaId5 = createTestMedia($db, 'test-transaction', 'image/jpeg', 4000000);
    $testMediaIds[] = $mediaId5;
    
    $metadataDb->beginTransaction();
    $metadataDb->updateMedia($mediaId5, ['common_name' => 'transaction-updated']);
    $metadataDb->commit();
    
    $media = $metadataDb->getMediaById($mediaId5);
    
    if ($media !== null && $media->commonName === 'transaction-updated') {
        echo "✓ Update persisted correctly after transaction commit\n";
    } else {
        echo "✗ FAILED: Update not persisted after transaction\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 6: Update rollback
    echo "Test 6: Update rollback on transaction failure\n";
    $mediaId6 = createTestMedia($db, 'test-rollback', 'image/jpeg', 3500000);
    $testMediaIds[] = $mediaId6;
    
    $metadataDb->beginTransaction();
    $metadataDb->updateMedia($mediaId6, ['common_name' => 'should-not-persist']);
    $metadataDb->rollback();
    
    $media = $metadataDb->getMediaById($mediaId6);
    
    if ($media !== null && $media->commonName === 'test-rollback') {
        echo "✓ Update correctly rolled back\n";
    } else {
        echo "✗ FAILED: Update not rolled back properly\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    echo "=== Test Summary ===\n";
    if ($allTestsPassed) {
        echo "✓ ALL METADATA UPDATE PERSISTENCE TESTS PASSED\n";
    } else {
        echo "✗ SOME METADATA UPDATE PERSISTENCE TESTS FAILED\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    $allTestsPassed = false;
} finally {
    // Clean up test data
    if (isset($db)) {
        foreach ($testMediaIds as $mediaId) {
            try {
                $db->exec("DELETE FROM media WHERE id = " . $db->quote($mediaId));
            } catch (Exception $e) {
                // Ignore cleanup errors
            }
        }
    }
}

exit($allTestsPassed ? 0 : 1);

function createTestMedia($db, $commonName, $mimeType, $fileSize) {
    $mediaId = 'test-update-' . bin2hex(random_bytes(8));
    $filePath = "/uploads/media/{$commonName}/{$mediaId}.jpg";
    $thumbnailPath = "/uploads/media/{$commonName}/thumb_{$mediaId}.jpg";
    
    $stmt = $db->prepare("
        INSERT INTO media (id, common_name, media_type, original_format, file_path, thumbnail_path, file_size_bytes, width, height, upload_timestamp)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$mediaId, $commonName, 'image', 'jpg', $filePath, $thumbnailPath, $fileSize, 1920, 1080]);
    
    return $mediaId;
}

function addExifData($db, $mediaId) {
    $stmt = $db->prepare("
        INSERT INTO exif_data (media_id, camera_make, camera_model, date_taken, exposure_time, f_number, iso, focal_length, gps_latitude, gps_longitude)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $mediaId,
        'Canon',
        'EOS 5D Mark IV',
        '2024-01-15 10:30:00',
        '1/500',
        'f/5.6',
        400,
        '70mm',
        55.9533,
        -3.1883
    ]);
}

function addEnrichmentData($db, $mediaId) {
    $stmt = $db->prepare("
        INSERT INTO enrichment_data (media_id, description, location, historical_info, source_url)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $mediaId,
        'Original description',
        'Original location',
        'Original historical info',
        'https://en.wikipedia.org/wiki/Original'
    ]);
}
