<?php
require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

echo "<h2>Image Path Check</h2>";

// Get first 5 media items
$stmt = $db->prepare("SELECT id, common_name, file_path, thumbnail_path FROM media LIMIT 5");
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Common Name</th><th>File Path (DB)</th><th>File Exists?</th><th>Thumbnail Path (DB)</th><th>Thumb Exists?</th></tr>";

foreach ($items as $item) {
    $filePath = __DIR__ . '/' . $item['file_path'];
    $thumbPath = __DIR__ . '/' . $item['thumbnail_path'];
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($item['common_name']) . "</td>";
    echo "<td>" . htmlspecialchars($item['file_path']) . "</td>";
    echo "<td style='color: " . (file_exists($filePath) ? 'green' : 'red') . "'>" . (file_exists($filePath) ? 'YES' : 'NO') . "</td>";
    echo "<td>" . htmlspecialchars($item['thumbnail_path']) . "</td>";
    echo "<td style='color: " . (file_exists($thumbPath) ? 'green' : 'red') . "'>" . (file_exists($thumbPath) ? 'YES' : 'NO') . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Test Image Display</h3>";
if (!empty($items)) {
    $testItem = $items[0];
    echo "<p>Testing: " . htmlspecialchars($testItem['common_name']) . "</p>";
    echo "<p>Path in DB: " . htmlspecialchars($testItem['file_path']) . "</p>";
    
    // Test different path constructions
    echo "<h4>From root (direct path):</h4>";
    echo "<img src='" . htmlspecialchars($testItem['file_path']) . "' style='max-width: 300px; border: 2px solid blue;' onerror='this.alt=\"FAILED\"'><br>";
    
    echo "<h4>Using serve_image.php:</h4>";
    echo "<img src='public/serve_image.php?id=" . urlencode($testItem['id']) . "&size=thumbnail' style='max-width: 300px; border: 2px solid green;' onerror='this.alt=\"FAILED\"'><br>";
}
?>
