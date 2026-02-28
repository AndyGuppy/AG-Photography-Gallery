<?php
$url = "https://www.bto.org/learn/about-birds/birdfacts/dipper";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_USERAGENT, 'ImageGalleryCMS/1.0');
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Follow redirects

$response = curl_exec($ch);
curl_close($ch);

echo "File size: " . strlen($response) . " bytes\n\n";

// Extract key sections
echo "=== LATIN NAME SECTION ===\n";
if (preg_match('/Scientific name:.*?<\/tr>/is', $response, $matches)) {
    echo $matches[0] . "\n";
}

echo "\n=== INTRODUCTION SECTION ===\n";
if (preg_match('/These aquatic birds.*?\./is', $response, $matches)) {
    echo $matches[0] . "\n";
}

echo "\n=== DISTRIBUTION TEXT ===\n";
if (preg_match('/primarily found.*?\./is', $response, $matches)) {
    echo $matches[0] . "\n";
}

echo "\n=== HABITAT TEXT ===\n";
if (preg_match('/exclusively associated.*?\./is', $response, $matches)) {
    echo $matches[0] . "\n";
}
