<?php
/**
 * Run Audit Trail Creation Property Test
 * 
 * Property 26: Audit trail creation
 * For any metadata edit operation, an audit log entry should be created 
 * recording the change with old and new values.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

echo "=== Property 26: Audit Trail Creation Test ===\n\n";

$allTestsPassed = true;
$testMediaIds = [];

try {
    $db = Connection::getInstance();
    $metadataDb = new MetadataDatabase($db);
    
    // Clean up any existing test data
    $db->exec("DELETE FROM media WHERE id LIKE 'test-audit-%'");
    $db->exec("DELETE FROM audit_log WHERE media_id LIKE 'test-audit-%'");
    
    // Test Case 1: Audit log for common name update
    echo "Test 1: Audit log created for common name update\n";
    $mediaId1 = createTestMedia($db, 'original-name', 'image/jpeg', 5000000);
    $testMediaIds[] = $mediaId1;
    
    $metadataDb->logAuditEntry($mediaId1, 'update', 'common_name', 'original-name', 'updated-name');
    
    $auditLogs = getAuditLogs($db, $mediaId1);
    
    if (count($auditLogs) === 1 && $auditLogs[0]['field_name'] === 'common_name' && 
        $auditLogs[0]['old_value'] === 'original-name' && $auditLogs[0]['new_value'] === 'updated-name') {
        echo "✓ Audit log created correctly for common name update\n";
    } else {
        echo "✗ FAILED: Audit log not created or incorrect\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 2: Audit log for EXIF data update
    echo "Test 2: Audit log created for EXIF data update\n";
    $mediaId2 = createTestMedia($db, 'test-exif', 'image/jpeg', 3000000);
    $testMediaIds[] = $mediaId2;
    
    $metadataDb->logAuditEntry($mediaId2, 'update', 'camera_make', 'Canon', 'Nikon');
    $metadataDb->logAuditEntry($mediaId2, 'update', 'iso', '400', '800');
    
    $auditLogs = getAuditLogs($db, $mediaId2);
    
    if (count($auditLogs) === 2) {
        echo "✓ Multiple audit logs created for EXIF updates\n";
    } else {
        echo "✗ FAILED: Expected 2 audit logs, got " . count($auditLogs) . "\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 3: Audit log for enrichment data update
    echo "Test 3: Audit log created for enrichment data update\n";
    $mediaId3 = createTestMedia($db, 'test-enrichment', 'image/png', 2000000);
    $testMediaIds[] = $mediaId3;
    
    $metadataDb->logAuditEntry($mediaId3, 'update', 'description', 'Old description', 'New description');
    
    $auditLogs = getAuditLogs($db, $mediaId3);
    
    if (count($auditLogs) === 1 && $auditLogs[0]['action'] === 'update') {
        echo "✓ Audit log created for enrichment update\n";
    } else {
        echo "✗ FAILED: Audit log not created for enrichment update\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 4: Audit log for media creation
    echo "Test 4: Audit log for media creation\n";
    $mediaId4 = createTestMedia($db, 'test-create', 'image/gif', 1500000);
    $testMediaIds[] = $mediaId4;
    
    $metadataDb->logAuditEntry($mediaId4, 'create', 'media', '', $mediaId4);
    
    $auditLogs = getAuditLogs($db, $mediaId4);
    
    if (count($auditLogs) === 1 && $auditLogs[0]['action'] === 'create') {
        echo "✓ Audit log created for media creation\n";
    } else {
        echo "✗ FAILED: Audit log not created for media creation\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 5: Audit log for media deletion
    echo "Test 5: Audit log for media deletion\n";
    $mediaId5 = createTestMedia($db, 'test-delete', 'image/jpeg', 4000000);
    $testMediaIds[] = $mediaId5;
    
    $metadataDb->logAuditEntry($mediaId5, 'delete', 'media', $mediaId5, '');
    
    $auditLogs = getAuditLogs($db, $mediaId5);
    
    if (count($auditLogs) === 1 && $auditLogs[0]['action'] === 'delete') {
        echo "✓ Audit log created for media deletion\n";
    } else {
        echo "✗ FAILED: Audit log not created for media deletion\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    // Test Case 6: Audit log timestamp
    echo "Test 6: Audit log includes timestamp\n";
    $mediaId6 = createTestMedia($db, 'test-timestamp', 'image/jpeg', 3500000);
    $testMediaIds[] = $mediaId6;
    
    $beforeTime = time();
    $metadataDb->logAuditEntry($mediaId6, 'update', 'test_field', 'old', 'new');
    $afterTime = time();
    
    $auditLogs = getAuditLogs($db, $mediaId6);
    
    if (count($auditLogs) === 1 && !empty($auditLogs[0]['changed_at'])) {
        $logTime = strtotime($auditLogs[0]['changed_at']);
        if ($logTime >= $beforeTime && $logTime <= $afterTime + 1) {
            echo "✓ Audit log includes correct timestamp\n";
        } else {
            echo "✗ FAILED: Audit log timestamp out of range\n";
            $allTestsPassed = false;
        }
    } else {
        echo "✗ FAILED: Audit log missing timestamp\n";
        $allTestsPassed = false;
    }
    echo "\n";
    
    echo "=== Test Summary ===\n";
    if ($allTestsPassed) {
        echo "✓ ALL AUDIT TRAIL CREATION TESTS PASSED\n";
    } else {
        echo "✗ SOME AUDIT TRAIL CREATION TESTS FAILED\n";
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
                $db->exec("DELETE FROM audit_log WHERE media_id = " . $db->quote($mediaId));
            } catch (Exception $e) {
                // Ignore cleanup errors
            }
        }
    }
}

exit($allTestsPassed ? 0 : 1);

function createTestMedia($db, $commonName, $mimeType, $fileSize) {
    $mediaId = 'test-audit-' . bin2hex(random_bytes(8));
    $filePath = "/uploads/media/{$commonName}/{$mediaId}.jpg";
    $thumbnailPath = "/uploads/media/{$commonName}/thumb_{$mediaId}.jpg";
    
    $stmt = $db->prepare("
        INSERT INTO media (id, common_name, media_type, original_format, file_path, thumbnail_path, file_size_bytes, width, height, upload_timestamp)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$mediaId, $commonName, 'image', 'jpg', $filePath, $thumbnailPath, $fileSize, 1920, 1080]);
    
    return $mediaId;
}

function getAuditLogs($db, $mediaId) {
    $stmt = $db->prepare("SELECT * FROM audit_log WHERE media_id = ? ORDER BY changed_at DESC");
    $stmt->execute([$mediaId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
