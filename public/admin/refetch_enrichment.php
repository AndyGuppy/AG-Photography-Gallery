<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;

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
    
    // Re-fetch enrichment data
    $enrichmentService = new WebEnrichmentService($db);
    $enrichmentData = $enrichmentService->enrichByCommonName($media->commonName);
    
    // Check if enrichment data already exists
    $existingData = $metadataDb->getEnrichmentData($mediaId);
    
    if ($existingData) {
        // Update existing enrichment data
        $updates = [
            'description' => $enrichmentData->description,
            'location' => $enrichmentData->location,
            'historical_info' => $enrichmentData->historicalInfo
        ];
        $success = $metadataDb->updateEnrichmentData($mediaId, $updates);
    } else {
        // Insert new enrichment data
        $success = $metadataDb->insertEnrichmentData($mediaId, $enrichmentData);
    }
    
    if ($success) {
        // Log audit entry
        $metadataDb->logAuditEntry($mediaId, 'update', 'enrichment_data', null, 're-fetched');
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update enrichment data']);
    }
    
} catch (Exception $e) {
    error_log("Error re-fetching enrichment: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
