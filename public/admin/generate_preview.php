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
    
    error_log("Preview params - Sharpness: {$params->sharpness}, Contrast: {$params->contrast}, Brightness: {$params->brightness}");
    
    // Generate preview
    $adjuster = new ImageAdjuster();
    $previewPath = $adjuster->generatePreview($imagePath, $params);
    
    if ($previewPath) {
        // Preview is in /tmp, serve it through serve_preview.php
        $filename = basename($previewPath);
        echo json_encode([
            'success' => true,
            'previewPath' => 'serve_preview.php?file=' . urlencode($filename)
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to generate preview']);
    }
    
} catch (Exception $e) {
    error_log("Error generating preview: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
