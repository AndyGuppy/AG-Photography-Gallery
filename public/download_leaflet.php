<?php
/**
 * Download Leaflet library locally
 */

echo "Downloading Leaflet library...\n\n";

// Create directory for Leaflet
$leafletDir = __DIR__ . '/js/leaflet';
if (!is_dir($leafletDir)) {
    mkdir($leafletDir, 0755, true);
    echo "✓ Created directory: public/js/leaflet\n";
}

// Download Leaflet CSS
echo "Downloading Leaflet CSS...\n";
$cssUrl = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
$cssContent = @file_get_contents($cssUrl);
if ($cssContent) {
    file_put_contents($leafletDir . '/leaflet.css', $cssContent);
    echo "✓ Downloaded leaflet.css\n";
} else {
    echo "✗ Failed to download CSS\n";
}

// Download Leaflet JS
echo "Downloading Leaflet JS...\n";
$jsUrl = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
$jsContent = @file_get_contents($jsUrl);
if ($jsContent) {
    file_put_contents($leafletDir . '/leaflet.js', $jsContent);
    echo "✓ Downloaded leaflet.js\n";
} else {
    echo "✗ Failed to download JS\n";
}

// Download marker images
echo "Downloading marker images...\n";
$images = [
    'marker-icon.png',
    'marker-icon-2x.png',
    'marker-shadow.png'
];

$imagesDir = $leafletDir . '/images';
if (!is_dir($imagesDir)) {
    mkdir($imagesDir, 0755, true);
}

foreach ($images as $image) {
    $imageUrl = "https://unpkg.com/leaflet@1.9.4/dist/images/$image";
    $imageContent = @file_get_contents($imageUrl);
    if ($imageContent) {
        file_put_contents($imagesDir . '/' . $image, $imageContent);
        echo "✓ Downloaded $image\n";
    } else {
        echo "✗ Failed to download $image\n";
    }
}

// Download MarkerCluster
echo "\nDownloading MarkerCluster plugin...\n";
$clusterDir = __DIR__ . '/js/markercluster';
if (!is_dir($clusterDir)) {
    mkdir($clusterDir, 0755, true);
}

$clusterCssUrl = 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css';
$clusterCss = @file_get_contents($clusterCssUrl);
if ($clusterCss) {
    file_put_contents($clusterDir . '/MarkerCluster.css', $clusterCss);
    echo "✓ Downloaded MarkerCluster.css\n";
}

$clusterDefaultCssUrl = 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css';
$clusterDefaultCss = @file_get_contents($clusterDefaultCssUrl);
if ($clusterDefaultCss) {
    file_put_contents($clusterDir . '/MarkerCluster.Default.css', $clusterDefaultCss);
    echo "✓ Downloaded MarkerCluster.Default.css\n";
}

$clusterJsUrl = 'https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js';
$clusterJs = @file_get_contents($clusterJsUrl);
if ($clusterJs) {
    file_put_contents($clusterDir . '/leaflet.markercluster.js', $clusterJs);
    echo "✓ Downloaded leaflet.markercluster.js\n";
}

echo "\n✓ Download complete!\n";
echo "\nFiles saved to:\n";
echo "- public/js/leaflet/\n";
echo "- public/js/markercluster/\n";
