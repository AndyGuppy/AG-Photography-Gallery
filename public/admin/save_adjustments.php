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
    
    // Get absolute path to image
    $basePath = dirname(dirname(__DIR__));
    $imagePath = $basePath . '/' . $media->filePath;
    
    if (!file_exists($imagePath)) {
        echo json_encode(['success' => false, 'error' => 'Image file not found']);
        exit;
    }
    
    // Create adjustment parameters
    $params = new AdjustmentParameters();
    $params->contrast = (float)($_POST['contrast'] ?? 0);
    $params->brightness = (float)($_POST['brightness'] ?? 0);
    $params->saturation = (float)($_POST['saturation'] ?? 0);
    $params->gamma = (float)($_POST['gamma'] ?? 1.0);
    $params->sharpness = (float)($_POST['sharpness'] ?? 0);
    
    // Apply manual adjustments
    $adjuster = new ImageAdjuster();
    $result = $adjuster->applyManualAdjustments($imagePath, $params);
    
    if ($result->success) {
        // Update media record with adjusted path
        $relativePath = str_replace($basePath . '/', '', $result->adjustedPath);
        $metadataDb->updateMedia($mediaId, [
            'adjusted_path' => $relativePath,
            'use_adjusted' => 1
        ]);
        
        // Check if adjustment data exists
        $existingData = $metadataDb->getAdjustmentData($mediaId);
        
        if ($existingData) {
            // Update existing adjustment data
            $metadataDb->updateAdjustmentData($mediaId, $params, false);
        } else {
            // Insert new adjustment data
            $metadataDb->insertAdjustmentData($mediaId, $params, false, true);
        }
        
        // Log audit entry
        $metadataDb->logAuditEntry($mediaId, 'update', 'adjustments', null, 'manual adjustments applied');
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to apply adjustments']);
    }
    
} catch (Exception $e) {
    error_log("Error saving adjustments: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
