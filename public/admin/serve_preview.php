<?php
// Serve preview images from /tmp directory
$file = $_GET['file'] ?? '';

if (empty($file)) {
    http_response_code(400);
    exit('No file specified');
}

// Extract just the filename, removing any path and query string
$file = basename(parse_url($file, PHP_URL_PATH));

// Security: only allow files that match the preview pattern
if (!preg_match('/^[a-f0-9\-]+_preview_[a-f0-9]+\.(jpg|jpeg|png)$/i', $file)) {
    http_response_code(403);
    error_log("Invalid preview file requested: " . $file);
    exit('Invalid file');
}

$filePath = '/tmp/' . $file;

if (!file_exists($filePath)) {
    http_response_code(404);
    error_log("Preview file not found: " . $filePath);
    exit('File not found');
}

// Serve the image
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $filePath);
finfo_close($finfo);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache, must-revalidate');
readfile($filePath);
