<?php
/**
 * Get Media List API
 * Returns list of all media items for the media picker
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    
    // Get all media items (images only for now)
    $stmt = $db->prepare("
        SELECT id, common_name, media_type, file_path, thumbnail_path
        FROM media
        WHERE media_type = 'image'
        ORDER BY upload_timestamp DESC
    ");
    $stmt->execute();
    $media = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'media' => $media
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
