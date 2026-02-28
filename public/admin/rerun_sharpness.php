<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Sharpness\SharpnessAnalyzer;
use ImageGalleryCMS\Sharpness\ImageEnhancer;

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
    
    // Run sharpness analysis
    $analyzer = new SharpnessAnalyzer();
    $result = $analyzer->analyzeSharpness($imagePath);
    
    // Apply sharpening if needed
    $sharpeningApplied = false;
    $sharpeningStrength = null;
    
    if ($result->needsSharpening) {
        $enhancer = new ImageEnhancer();
        $strength = $enhancer->determineStrength($result->sharpnessScore);
        $enhancementResult = $enhancer->sharpenImage($imagePath, $strength);
        
        if ($enhancementResult->success) {
            $sharpeningApplied = true;
            $sharpeningStrength = $enhancementResult->appliedStrength;
            
            // Update media record with sharpened path
            $metadataDb->updateMedia($mediaId, [
                'sharpened_path' => str_replace($basePath . '/', '', $enhancementResult->sharpenedPath)
            ]);
        }
    }
    
    // Delete old sharpness analysis
    $stmt = $db->prepare("DELETE FROM sharpness_analysis WHERE media_id = ?");
    $stmt->execute([$mediaId]);
    
    // Insert new sharpness analysis
    $success = $metadataDb->insertSharpnessAnalysis($mediaId, $result, $sharpeningApplied, $sharpeningStrength);
    
    if ($success) {
        // Log audit entry
        $metadataDb->logAuditEntry($mediaId, 'update', 'sharpness_analysis', null, 're-analyzed');
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save sharpness analysis']);
    }
    
} catch (Exception $e) {
    error_log("Error re-running sharpness analysis: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
