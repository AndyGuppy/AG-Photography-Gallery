<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Adjustment\ImageAdjuster;
use ImageGalleryCMS\Adjustment\AdjustmentParameters;

requireAuth();

header('Content-Type: application/json');

$mediaId = $_POST['mediaId'] ?? null;
$type = $_POST['type'] ?? 'original';

if (!$mediaId) {
    echo json_encode(['success' => false, 'error' => 'Media ID is required']);
    exit;
}

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);

try {
    // Get media record
    $media = $metadataDb->getMediaById($mediaId);
    
    if (!$media) {
        echo json_encode(['success' => false, 'error' => 'Media not found']);
        exit;
    }
    
    if ($type === 'original') {
        // Reset to original (no adjustments)
        $params = new AdjustmentParameters();
        $params->contrast = 0;
        $params->brightness = 0;
        $params->saturation = 0;
        $params->gamma = 1.0;
        $params->sharpness = 0;
        
        // Update or insert adjustment data
        $existingData = $metadataDb->getAdjustmentData($mediaId);
        
        if ($existingData) {
            $metadataDb->updateAdjustmentData($mediaId, $params, false);
        } else {
            $metadataDb->insertAdjustmentData($mediaId, $params, false, false);
        }
        
        // Update media to use original
        $metadataDb->updateMedia($mediaId, ['use_adjusted' => 0]);
        
        // Log audit entry
        $metadataDb->logAuditEntry($mediaId, 'update', 'adjustments', null, 'reset to original');
        
        echo json_encode(['success' => true]);
        
    } elseif ($type === 'automatic') {
        // Re-run automatic adjustments
        $basePath = dirname(dirname(__DIR__));
        $imagePath = $basePath . '/' . $media->filePath;
        
        if (!file_exists($imagePath)) {
            echo json_encode(['success' => false, 'error' => 'Image file not found']);
            exit;
        }
        
        $adjuster = new ImageAdjuster();
        $result = $adjuster->analyzeAndAdjust($imagePath);
        
        if ($result->success) {
            // Update media record with adjusted path
            $relativePath = str_replace($basePath . '/', '', $result->adjustedPath);
            $metadataDb->updateMedia($mediaId, [
                'adjusted_path' => $relativePath,
                'use_adjusted' => 1
            ]);
            
            // Update adjustment data
            $existingData = $metadataDb->getAdjustmentData($mediaId);
            
            if ($existingData) {
                $metadataDb->updateAdjustmentData($mediaId, $result->appliedParams, true);
            } else {
                $metadataDb->insertAdjustmentData($mediaId, $result->appliedParams, true, true);
            }
            
            // Log audit entry
            $metadataDb->logAuditEntry($mediaId, 'update', 'adjustments', null, 'reset to automatic');
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to apply automatic adjustments']);
        }
        
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid reset type']);
    }
    
} catch (Exception $e) {
    error_log("Error resetting adjustments: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
