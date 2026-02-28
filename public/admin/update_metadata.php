<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

requireAuth();

header('Content-Type: application/json');

$mediaId = $_POST['mediaId'] ?? null;
$type = $_POST['type'] ?? 'basic';

if (!$mediaId) {
    echo json_encode(['success' => false, 'error' => 'Media ID is required']);
    exit;
}

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);

try {
    if ($type === 'basic') {
        // Update basic information
        $commonName = $_POST['common_name'] ?? null;
        
        if (!$commonName) {
            echo json_encode(['success' => false, 'error' => 'Common name is required']);
            exit;
        }
        
        // Get old value for audit log
        $media = $metadataDb->getMediaById($mediaId);
        $oldName = $media->commonName;
        
        // Update media record
        $success = $metadataDb->updateMedia($mediaId, ['common_name' => $commonName]);
        
        if ($success) {
            // Log audit entry
            $metadataDb->logAuditEntry($mediaId, 'update', 'common_name', $oldName, $commonName);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update media']);
        }
        
    } elseif ($type === 'exif') {
        // Update EXIF data
        $updates = [];
        
        if (isset($_POST['camera_make'])) $updates['camera_make'] = $_POST['camera_make'];
        if (isset($_POST['camera_model'])) $updates['camera_model'] = $_POST['camera_model'];
        if (isset($_POST['exposure_time'])) $updates['exposure_time'] = $_POST['exposure_time'];
        if (isset($_POST['f_number'])) $updates['f_number'] = $_POST['f_number'];
        if (isset($_POST['iso'])) $updates['iso'] = $_POST['iso'];
        if (isset($_POST['focal_length'])) $updates['focal_length'] = $_POST['focal_length'];
        
        $success = $metadataDb->updateExifData($mediaId, $updates);
        
        if ($success) {
            // Log audit entry
            foreach ($updates as $field => $value) {
                $metadataDb->logAuditEntry($mediaId, 'update', $field, null, $value);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update EXIF data']);
        }
        
    } elseif ($type === 'enrichment') {
        // Update enrichment data
        $updates = [];
        
        if (isset($_POST['description'])) $updates['description'] = $_POST['description'];
        if (isset($_POST['location'])) $updates['location'] = $_POST['location'];
        if (isset($_POST['historical_info'])) $updates['historical_info'] = $_POST['historical_info'];
        
        $success = $metadataDb->updateEnrichmentData($mediaId, $updates);
        
        if ($success) {
            // Log audit entry
            foreach ($updates as $field => $value) {
                $metadataDb->logAuditEntry($mediaId, 'update', $field, null, $value);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to update enrichment data']);
        }
        
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid update type']);
    }
    
} catch (Exception $e) {
    error_log("Error updating metadata: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
