<?php
echo "<h2>PHP Extensions Check</h2>";

$requiredExtensions = [
    'gd' => 'Image processing (thumbnails, sharpness analysis)',
    'exif' => 'EXIF data extraction from images',
    'pdo' => 'Database connectivity',
    'pdo_sqlite' => 'SQLite database support',
    'mbstring' => 'Multi-byte string handling',
    'fileinfo' => 'File type detection',
    'curl' => 'Web enrichment API calls'
];

echo "<h3>Required Extensions:</h3>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>Extension</th><th>Status</th><th>Purpose</th></tr>";

foreach ($requiredExtensions as $ext => $purpose) {
    $loaded = extension_loaded($ext);
    $status = $loaded ? "✓ Enabled" : "✗ Missing";
    $color = $loaded ? "green" : "red";
    echo "<tr>";
    echo "<td><strong>$ext</strong></td>";
    echo "<td style='color: $color;'>$status</td>";
    echo "<td>$purpose</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>How to Enable Missing Extensions:</h3>";
echo "<ol>";
echo "<li>Open <code>C:\\xampp\\php\\php.ini</code> in a text editor</li>";
echo "<li>Find the line with the extension name (e.g., <code>;extension=gd</code>)</li>";
echo "<li>Remove the semicolon at the start of the line to uncomment it</li>";
echo "<li>Save the file</li>";
echo "<li>Restart Apache from XAMPP Control Panel</li>";
echo "</ol>";

echo "<h3>Common Extensions to Enable:</h3>";
echo "<pre>";
echo "extension=gd\n";
echo "extension=exif\n";
echo "extension=mbstring\n";
echo "extension=curl\n";
echo "</pre>";

echo "<h3>Current PHP Version:</h3>";
echo phpversion();

echo "<h3>All Loaded Extensions:</h3>";
echo "<pre>";
print_r(get_loaded_extensions());
echo "</pre>";
?>
