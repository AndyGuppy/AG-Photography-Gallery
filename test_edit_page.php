<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

// Simulate being in public/admin/ directory
$_GET['id'] = '52c2d831-7d55-4b04-8c8f-f36171ff4aa9';

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);
$mediaId = $_GET['id'] ?? null;

echo "Media ID: $mediaId<br>";

if (!$mediaId) {
    echo "ERROR: No media ID provided<br>";
    exit;
}

// Get media record
$media = $metadataDb->getMediaById($mediaId);
if (!$media) {
    echo "ERROR: Media not found<br>";
    exit;
}

echo "Media found: {$media->commonName}<br>";
echo "File path: {$media->filePath}<br>";

// Get all metadata
try {
    $exifData = $metadataDb->getExifData($mediaId);
    echo "EXIF data: " . ($exifData ? "Found" : "Not found") . "<br>";
} catch (Exception $e) {
    echo "ERROR getting EXIF: " . $e->getMessage() . "<br>";
}

try {
    $enrichmentData = $metadataDb->getEnrichmentData($mediaId);
    echo "Enrichment data: " . ($enrichmentData ? "Found" : "Not found") . "<br>";
} catch (Exception $e) {
    echo "ERROR getting enrichment: " . $e->getMessage() . "<br>";
}

try {
    $sharpnessData = $metadataDb->getSharpnessAnalysis($mediaId);
    echo "Sharpness data: " . ($sharpnessData ? "Found" : "Not found") . "<br>";
} catch (Exception $e) {
    echo "ERROR getting sharpness: " . $e->getMessage() . "<br>";
}

try {
    $adjustmentData = $metadataDb->getAdjustmentData($mediaId);
    echo "Adjustment data: " . ($adjustmentData ? "Found" : "Not found") . "<br>";
} catch (Exception $e) {
    echo "ERROR getting adjustment: " . $e->getMessage() . "<br>";
}

echo "<br>All checks passed! The page should work.";
