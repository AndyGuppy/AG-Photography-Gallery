<?php
echo "<h2>FFmpeg Test</h2>";

// Test if FFmpeg is available
exec('ffmpeg -version 2>&1', $output, $returnCode);

echo "<h3>Return Code: $returnCode</h3>";
echo "<p>" . ($returnCode === 0 ? "✅ FFmpeg is available!" : "❌ FFmpeg is NOT available") . "</p>";

if ($returnCode === 0) {
    echo "<h3>FFmpeg Version:</h3>";
    echo "<pre>" . htmlspecialchars(implode("\n", array_slice($output, 0, 10))) . "</pre>";
} else {
    echo "<h3>Error Output:</h3>";
    echo "<pre>" . htmlspecialchars(implode("\n", $output)) . "</pre>";
    
    echo "<h3>Troubleshooting:</h3>";
    echo "<ul>";
    echo "<li>Make sure Apache has been restarted after installing FFmpeg</li>";
    echo "<li>Check that FFmpeg is in your system PATH</li>";
    echo "<li>Try restarting your computer if the issue persists</li>";
    echo "</ul>";
}
