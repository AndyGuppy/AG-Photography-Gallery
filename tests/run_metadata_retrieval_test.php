<?php
/**
 * Run Metadata Retrieval Property Test Manually
 * 
 * Property 22: Metadata retrieval completeness
 * For any image selection, all associated metadata (EXIF, enrichment, sharpness) 
 * should be retrieved and returned.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

echo "=== Property 22: Metadata Retrieval Completeness Test ===\n\n";

$allTestsPassed = true;
$testMediaIds = [];

try {
    $db = Connection::getInstance();
    $metadataDb = new MetadataDatabase($db);
    
    // Clean up any existing test data
    $db->exec("DELETE FROM media WHERE id LIKE 'test-metadata-%'");
    
    // Test Case 1: Media with all metadata types
    echo "Test 1: Media with EXIF, Enrichment, and Sharpness data\n";
    $mediaId1 = createTestMedia($db, 'test-bird', 'image/jpeg', 5000000);
    $testMediaIds[] = $mediaId1;
    addExifData($db, $mediaId1);
    addEnrichmentData($db, $mediaId1);
    addSharpnessData($db, $mediaId1);
    
    $media = $metadataDb->getMediaById($mediaId1);
    $exif = $metadataDb->getExifData($mediaId1);
    $enrichment = $metadataDb->getEnrichmentData($mediaId1);
    $sharpness = $metadataDb->getSharpnessAnalysis($mediaId1);
    
    if ($media !== null && $exif !== null && $enrichment !== null && $sharpness !== null) {
        echo "✓ All metadata types retrieved successfully\n";
    } else {
        echo "✗ FAILED: Not all metadata types retrieved\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 2: Media with only EXIF data
    echo "Test 2: Media with only EXIF data\n";
    $mediaId2 = createTestMedia($db, 'test-landscape', 'image/png', 3000000);
    $testMediaIds[] = $mediaId2;
    addExifData($db, $mediaId2);
    
    $media = $metadataDb->getMediaById($mediaId2);
    $exif = $metadataDb->getExifData($mediaId2);
    $enrichment = $metadataDb->getEnrichmentData($mediaId2);
    $sharpness = $metadataDb->getSharpnessAnalysis($mediaId2);
    
    if ($media !== null && $exif !== null && $enrichment === null && $sharpness === null) {
        echo "✓ EXIF data retrieved, other metadata correctly null\n";
    } else {
        echo "✗ FAILED: Metadata retrieval incorrect\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 3: Media with no metadata
    echo "Test 3: Media with no additional metadata\n";
    $mediaId3 = createTestMedia($db, 'test-photo', 'image/gif', 1000000);
    $testMediaIds[] = $mediaId3;
    
    $media = $metadataDb->getMediaById($mediaId3);
    $exif = $metadataDb->getExifData($mediaId3);
    $enrichment = $metadataDb->getEnrichmentData($mediaId3);
    $sharpness = $metadataDb->getSharpnessAnalysis($mediaId3);
    
    if ($media !== null && $exif === null && $enrichment === null && $sharpness === null) {
        echo "✓ Media retrieved, all metadata correctly null\n";
    } else {
        echo "✗ FAILED: Metadata retrieval incorrect\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 4: Media with enrichment and sharpness only
    echo "Test 4: Media with enrichment and sharpness data only\n";
    $mediaId4 = createTestMedia($db, 'test-wildlife', 'image/jpeg', 8000000);
    $testMediaIds[] = $mediaId4;
    addEnrichmentData($db, $mediaId4);
    addSharpnessData($db, $mediaId4);
    
    $media = $metadataDb->getMediaById($mediaId4);
    $exif = $metadataDb->getExifData($mediaId4);
    $enrichment = $metadataDb->getEnrichmentData($mediaId4);
    $sharpness = $metadataDb->getSharpnessAnalysis($mediaId4);
    
    if ($media !== null && $exif === null && $enrichment !== null && $sharpness !== null) {
        echo "✓ Enrichment and sharpness retrieved, EXIF correctly null\n";
    } else {
        echo "✗ FAILED: Metadata retrieval incorrect\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 5: Non-existent media
    echo "Test 5: Non-existent media ID\n";
    $media = $metadataDb->getMediaById('non-existent-id');
    
    if ($media === null) {
        echo "✓ Non-existent media correctly returns null\n";
    } else {
        echo "✗ FAILED: Non-existent media should return null\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    echo "=== Test Summary ===\n";
    if ($allTestsPassed) {
        echo "✓ ALL METADATA RETRIEVAL PROPERTY TESTS PASSED\n";
    } else {
        echo "✗ SOME METADATA RETRIEVAL PROPERTY TESTS FAILED\n";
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
    $mediaId = 'test-metadata-' . bin2hex(random_bytes(8));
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
        'Test species description',
        'Test location information',
        'Test historical information',
        'https://en.wikipedia.org/wiki/Test'
    ]);
}

function addSharpnessData($db, $mediaId) {
    $stmt = $db->prepare("
        INSERT INTO sharpness_analysis (media_id, sharpness_score, quality_rating, sharpening_applied, sharpening_strength)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $mediaId,
        75.5,
        'sharp',
        0,
        null
    ]);
}

