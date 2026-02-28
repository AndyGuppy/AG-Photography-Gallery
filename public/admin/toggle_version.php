<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

requireAuth();

header('Content-Type: application/json');

$mediaId = $_POST['mediaId'] ?? null;
$version = $_POST['version'] ?? null;

if (!$mediaId || !$version) {
    echo json_encode(['success' => false, 'error' => 'Media ID and version are required']);
    exit;
}

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);

try {
    $updates = [];
    
    if ($version === 'original') {
        $updates['use_sharpened'] = 0;
    } elseif ($version === 'sharpened') {
        $updates['use_sharpened'] = 1;
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid version']);
        exit;
    }
    
    $success = $metadataDb->updateMedia($mediaId, $updates);
    
    if ($success) {
        // Log audit entry
        $metadataDb->logAuditEntry($mediaId, 'update', 'use_sharpened', null, $updates['use_sharpened']);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to toggle version']);
    }
    
} catch (Exception $e) {
    error_log("Error toggling version: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
