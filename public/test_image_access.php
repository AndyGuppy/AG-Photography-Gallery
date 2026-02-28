<?php
// Test if we can access uploaded images
$testPath = '../uploads/media/trial-1/6d3693a7-51df-4ccb-a1d0-c6ce2e343ca7.jpg';

echo "<h2>Image Access Test</h2>";
echo "<p>Testing path: <code>$testPath</code></p>";

$fullPath = __DIR__ . '/' . $testPath;
echo "<p>Full path: <code>$fullPath</code></p>";

if (file_exists($fullPath)) {
    echo "<p style='color: green;'>✓ File exists</p>";
    echo "<p>File size: " . filesize($fullPath) . " bytes</p>";
    
    // Try to display the image
    echo "<h3>Image Display Test:</h3>";
    echo "<img src='$testPath' style='max-width: 500px; border: 2px solid #ccc;' alt='Test image'>";
} else {
    echo "<p style='color: red;'>✗ File does not exist</p>";
    
    // Check if directory exists
    $dir = dirname($fullPath);
    if (is_dir($dir)) {
        echo "<p>Directory exists, listing files:</p>";
        $files = scandir($dir);
        echo "<ul>";
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                echo "<li>$file</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>Directory does not exist: $dir</p>";
    }
}
