<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

$mediaId = $_GET['id'] ?? null;
$size = $_GET['size'] ?? 'full'; // thumbnail, full

if (!$mediaId) {
    http_response_code(400);
    exit('Media ID required');
}

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);

try {
    // Get media record
    $media = $metadataDb->getMediaById($mediaId);
    
    if (!$media) {
        http_response_code(404);
        exit('Media not found');
    }
    
    // Determine which file to serve based on size and preferences
    $basePath = dirname(__DIR__);
    $filePath = null;
    
    if ($size === 'thumbnail') {
        // Always serve thumbnail for thumbnail requests
        $filePath = $basePath . '/' . $media->thumbnailPath;
    } else {
        // For full size, respect user preferences
        if ($media->useAdjusted && $media->adjustedPath) {
            $filePath = $basePath . '/' . $media->adjustedPath;
        } elseif ($media->useSharpened && $media->sharpenedPath) {
            $filePath = $basePath . '/' . $media->sharpenedPath;
        } else {
            $filePath = $basePath . '/' . $media->filePath;
        }
    }
    
    // Check if file exists
    if (!file_exists($filePath)) {
        http_response_code(404);
        exit('Image file not found');
    }
    
    // Get file info
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $filePath);
    finfo_close($finfo);
    
    // Set headers for caching
    $lastModified = filemtime($filePath);
    $etag = md5_file($filePath);
    
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($filePath));
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');
    header('ETag: "' . $etag . '"');
    header('Cache-Control: public, max-age=31536000'); // Cache for 1 year
    
    // Check if client has cached version
    $ifModifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? null;
    $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? null;
    
    if (($ifModifiedSince && strtotime($ifModifiedSince) === $lastModified) ||
        ($ifNoneMatch && trim($ifNoneMatch, '"') === $etag)) {
        http_response_code(304);
        exit;
    }
    
    // Serve the file
    readfile($filePath);
    
} catch (Exception $e) {
    error_log("Error serving image: " . $e->getMessage());
    http_response_code(500);
    exit('Error serving image');
}
