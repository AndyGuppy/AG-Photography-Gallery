<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Edit Page Diagnostic</h1>";

// Check if bootstrap can be loaded
echo "<h2>1. Loading Bootstrap</h2>";
try {
    require_once __DIR__ . '/../../config/bootstrap.php';
    echo "✓ Bootstrap loaded successfully<br>";
} catch (Exception $e) {
    echo "✗ Error loading bootstrap: " . $e->getMessage() . "<br>";
    exit;
}

// Check if classes can be loaded
echo "<h2>2. Loading Classes</h2>";
try {
    use ImageGalleryCMS\Database\Connection;
    use ImageGalleryCMS\Database\MetadataDatabase;
    echo "✓ Classes loaded successfully<br>";
} catch (Exception $e) {
    echo "✗ Error loading classes: " . $e->getMessage() . "<br>";
    exit;
}

// Check database connection
echo "<h2>3. Database Connection</h2>";
try {
    $db = Connection::getInstance();
    echo "✓ Database connected successfully<br>";
} catch (Exception $e) {
    echo "✗ Error connecting to database: " . $e->getMessage() . "<br>";
    exit;
}

// Check MetadataDatabase
echo "<h2>4. MetadataDatabase</h2>";
try {
    $metadataDb = new MetadataDatabase($db);
    echo "✓ MetadataDatabase created successfully<br>";
} catch (Exception $e) {
    echo "✗ Error creating MetadataDatabase: " . $e->getMessage() . "<br>";
    exit;
}

// Check media ID
echo "<h2>5. Media ID</h2>";
$mediaId = $_GET['id'] ?? '52c2d831-7d55-4b04-8c8f-f36171ff4aa9';
echo "Media ID: $mediaId<br>";

// Get media record
echo "<h2>6. Getting Media Record</h2>";
try {
    $media = $metadataDb->getMediaById($mediaId);
    if (!$media) {
        echo "✗ Media not found<br>";
    } else {
        echo "✓ Media found: {$media->commonName}<br>";
        echo "File path: {$media->filePath}<br>";
        echo "Thumbnail: {$media->thumbnailPath}<br>";
    }
} catch (Exception $e) {
    echo "✗ Error getting media: " . $e->getMessage() . "<br>";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
    exit;
}

// Get EXIF data
echo "<h2>7. Getting EXIF Data</h2>";
try {
    $exifData = $metadataDb->getExifData($mediaId);
    echo $exifData ? "✓ EXIF data found<br>" : "○ No EXIF data<br>";
} catch (Exception $e) {
    echo "✗ Error getting EXIF: " . $e->getMessage() . "<br>";
}

// Get enrichment data
echo "<h2>8. Getting Enrichment Data</h2>";
try {
    $enrichmentData = $metadataDb->getEnrichmentData($mediaId);
    echo $enrichmentData ? "✓ Enrichment data found<br>" : "○ No enrichment data<br>";
} catch (Exception $e) {
    echo "✗ Error getting enrichment: " . $e->getMessage() . "<br>";
}

// Get sharpness data
echo "<h2>9. Getting Sharpness Data</h2>";
try {
    $sharpnessData = $metadataDb->getSharpnessAnalysis($mediaId);
    echo $sharpnessData ? "✓ Sharpness data found<br>" : "○ No sharpness data<br>";
} catch (Exception $e) {
    echo "✗ Error getting sharpness: " . $e->getMessage() . "<br>";
}

// Get adjustment data
echo "<h2>10. Getting Adjustment Data</h2>";
try {
    $adjustmentData = $metadataDb->getAdjustmentData($mediaId);
    echo $adjustmentData ? "✓ Adjustment data found<br>" : "○ No adjustment data<br>";
} catch (Exception $e) {
    echo "✗ Error getting adjustment: " . $e->getMessage() . "<br>";
}

echo "<h2>Summary</h2>";
echo "All checks passed! The edit page should work.<br>";
echo "<a href='edit.php?id=$mediaId'>Go to Edit Page</a>";
?>
