<?php
echo "<h2>Handler Check</h2>";

$handlerPath = __DIR__ . '/upload_handler.php';
echo "Handler path: $handlerPath<br>";
echo "Exists: " . (file_exists($handlerPath) ? "✓ Yes" : "✗ No") . "<br>";
echo "Readable: " . (is_readable($handlerPath) ? "✓ Yes" : "✗ No") . "<br>";

echo "<h3>Current Directory:</h3>";
echo __DIR__ . "<br>";

echo "<h3>Files in admin directory:</h3>";
$files = scandir(__DIR__);
foreach ($files as $file) {
    if ($file !== '.' && $file !== '..') {
        echo "- $file<br>";
    }
}

echo "<h3>Request Info:</h3>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "<br>";
?>
