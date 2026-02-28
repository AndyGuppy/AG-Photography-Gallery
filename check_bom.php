<?php
$files = [
    'config/bootstrap.php',
    'config/autoload.php',
    'config/database.php',
    'src/Auth/admin_auth.php',
    'src/Auth/SecurityMiddleware.php',
    'src/Auth/SessionMiddleware.php',
    'src/Auth/AuthenticationSystem.php',
    'public/admin/edit.php'
];

echo "Checking for BOM and whitespace issues:\n\n";

foreach ($files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $hasBOM = (substr($content, 0, 3) === "\xEF\xBB\xBF");
        $hasWhitespace = (substr($content, 0, 5) !== '<?php');
        
        echo "$file: ";
        if ($hasBOM) {
            echo "HAS BOM! ";
        }
        if ($hasWhitespace && !$hasBOM) {
            echo "HAS WHITESPACE! First 20 bytes: " . bin2hex(substr($content, 0, 20));
        }
        if (!$hasBOM && !$hasWhitespace) {
            echo "OK";
        }
        echo "\n";
    } else {
        echo "$file: NOT FOUND\n";
    }
}
