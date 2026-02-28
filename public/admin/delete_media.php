<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

// Require authentication
requireAuth();

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    $db = Connection::getInstance();
    $metadataDb = new MetadataDatabase($db);

    // Handle single or bulk delete
    if (isset($input['mediaId'])) {
        // Single delete
        $mediaId = $input['mediaId'];
        
        // Get media record to find file paths
        $media = $metadataDb->getMediaById($mediaId);
        if (!$media) {
            throw new Exception('Media not found');
        }

        // Delete physical files
        $projectRoot = dirname(__DIR__, 2);
        $filesToDelete = [
            $media->filePath,
            $media->thumbnailPath,
            $media->sharpenedPath,
            $media->adjustedPath
        ];

        foreach ($filesToDelete as $file) {
            if ($file) {
                $absolutePath = $projectRoot . '/' . $file;
                if (file_exists($absolutePath)) {
                    unlink($absolutePath);
                }
            }
        }

        // Log audit entry BEFORE deletion (while media_id still exists)
        try {
            $metadataDb->logAuditEntry($mediaId, 'delete', 'media', $media->commonName, null);
        } catch (Exception $e) {
            error_log("Failed to log audit entry: " . $e->getMessage());
        }

        // Delete database record (cascade deletes associated metadata)
        $deleted = $metadataDb->deleteMedia($mediaId);
        
        if (!$deleted) {
            throw new Exception('Failed to delete media record');
        }

        echo json_encode(['success' => true]);

    } elseif (isset($input['mediaIds']) && is_array($input['mediaIds'])) {
        // Bulk delete
        $deletedCount = 0;
        $errors = [];
        $projectRoot = dirname(__DIR__, 2);

        foreach ($input['mediaIds'] as $mediaId) {
            try {
                $media = $metadataDb->getMediaById($mediaId);
                if (!$media) {
                    continue;
                }

                // Delete physical files
                $filesToDelete = [
                    $media->filePath,
                    $media->thumbnailPath,
                    $media->sharpenedPath,
                    $media->adjustedPath
                ];

                foreach ($filesToDelete as $file) {
                    if ($file) {
                        $absolutePath = $projectRoot . '/' . $file;
                        if (file_exists($absolutePath)) {
                            unlink($absolutePath);
                        }
                    }
                }

                // Log audit entry BEFORE deletion
                try {
                    $metadataDb->logAuditEntry($mediaId, 'delete', 'media', $media->commonName, null);
                } catch (Exception $e) {
                    error_log("Failed to log audit entry: " . $e->getMessage());
                }

                // Delete database record
                if ($metadataDb->deleteMedia($mediaId)) {
                    $deletedCount++;
                }

            } catch (Exception $e) {
                $errors[] = "Failed to delete {$mediaId}: " . $e->getMessage();
            }
        }

        echo json_encode([
            'success' => true,
            'deleted' => $deletedCount,
            'errors' => $errors
        ]);

    } else {
        throw new Exception('No media ID provided');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
