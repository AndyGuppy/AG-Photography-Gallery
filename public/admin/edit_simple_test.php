<?php
// Simplest possible test - output immediately
echo "START<br>";
flush();

error_reporting(E_ALL);
ini_set('display_errors', '1');

echo "1. Loading bootstrap...<br>";
flush();

try {
    require_once __DIR__ . '/../../config/bootstrap.php';
    echo "✓ Bootstrap loaded<br>";
    flush();
} catch (Exception $e) {
    die("Bootstrap error: " . $e->getMessage());
}

echo "2. Loading auth...<br>";
flush();

try {
    require_once __DIR__ . '/../../src/Auth/admin_auth.php';
    echo "✓ Auth loaded<br>";
    flush();
} catch (Exception $e) {
    die("Auth error: " . $e->getMessage());
}

echo "3. Testing database...<br>";
flush();

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

try {
    requireAuth();
    echo "✓ Auth passed<br>";
    flush();
} catch (Exception $e) {
    die("RequireAuth error: " . $e->getMessage());
}

try {
    $db = Connection::getInstance();
    echo "✓ Database connected<br>";
    flush();
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

try {
    $metadataDb = new MetadataDatabase($db);
    echo "✓ MetadataDatabase created<br>";
    flush();
} catch (Exception $e) {
    die("MetadataDatabase error: " . $e->getMessage());
}

$mediaId = 'c7c795de-c00f-408f-9a65-89198c558972';
echo "4. Testing getMediaById with ID: $mediaId<br>";
flush();

try {
    $media = $metadataDb->getMediaById($mediaId);
    if ($media) {
        echo "✓ Media found: " . htmlspecialchars($media->commonName) . "<br>";
        flush();
    } else {
        echo "✗ Media not found<br>";
        flush();
    }
} catch (Exception $e) {
    die("getMediaById error: " . $e->getMessage() . "<br><pre>" . $e->getTraceAsString() . "</pre>");
}

echo "5. Testing metadata methods...<br>";
flush();

try {
    $exifData = $metadataDb->getExifData($mediaId);
    echo "EXIF: " . ($exifData ? "Found" : "Not found") . "<br>";
    flush();
} catch (Exception $e) {
    echo "EXIF error: " . $e->getMessage() . "<br>";
    flush();
}

try {
    $enrichmentData = $metadataDb->getEnrichmentData($mediaId);
    echo "Enrichment: " . ($enrichmentData ? "Found" : "Not found") . "<br>";
    flush();
} catch (Exception $e) {
    echo "Enrichment error: " . $e->getMessage() . "<br>";
    flush();
}

try {
    $sharpnessData = $metadataDb->getSharpnessAnalysis($mediaId);
    echo "Sharpness: " . ($sharpnessData ? "Found" : "Not found") . "<br>";
    flush();
} catch (Exception $e) {
    echo "Sharpness error: " . $e->getMessage() . "<br>";
    flush();
}

try {
    $adjustmentData = $metadataDb->getAdjustmentData($mediaId);
    echo "Adjustment: " . ($adjustmentData ? "Found" : "Not found") . "<br>";
    flush();
} catch (Exception $e) {
    echo "Adjustment error: " . $e->getMessage() . "<br>";
    flush();
}

echo "<br><strong>ALL TESTS COMPLETED!</strong><br>";
echo "<a href='edit.php?id=$mediaId'>Try edit.php now</a>";
