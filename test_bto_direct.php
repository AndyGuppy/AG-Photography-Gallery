<?php
require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

// Simulate the BTO query
$commonName = 'Dipper';
$urlName = strtolower(str_replace(' ', '-', $commonName));
$url = "https://www.bto.org/learn/about-birds/birdfacts/{$urlName}";

echo "URL: $url\n\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'ImageGalleryCMS/1.0');

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response size: " . strlen($response) . " bytes\n\n";

if ($response === false || $httpCode !== 200) {
    echo "Request failed!\n";
    exit;
}

if (strlen($response) < 1000) {
    echo "Response too small!\n";
    exit;
}

$result = [];

// Extract Latin name
if (preg_match('/Scientific name:\s*<i>([A-Z][a-z]+\s+[a-z]+)<\/i>/is', $response, $matches)) {
    $result['latin_name'] = trim($matches[1]);
    echo "Latin Name: " . $result['latin_name'] . "\n";
} else {
    echo "Latin Name: NOT FOUND\n";
}

// Extract description
if (preg_match('/These aquatic birds[^<]*<[^>]*>([^<]+)/is', $response, $matches)) {
    $desc = strip_tags($matches[0]);
    $desc = html_entity_decode($desc, ENT_QUOTES | ENT_HTML5);
    $desc = preg_replace('/\s+/', ' ', $desc);
    $result['description'] = trim($desc);
    echo "Description: " . $result['description'] . "\n";
} else {
    echo "Description: NOT FOUND\n";
}

// Extract UK distribution
if (preg_match('/(?:primarily found|widespread|found year round)[^.]*?(?:Britain|UK|Ireland|England|Scotland|Wales)[^.]*?\./i', $response, $matches)) {
    $dist = strip_tags($matches[0]);
    $dist = html_entity_decode($dist, ENT_QUOTES | ENT_HTML5);
    $dist = preg_replace('/\s+/', ' ', $dist);
    $result['uk_distribution'] = trim($dist);
    echo "UK Distribution: " . $result['uk_distribution'] . "\n";
} else {
    echo "UK Distribution: NOT FOUND\n";
}

// Extract habitat
if (preg_match('/(?:exclusively associated with|habitat)[^.]*?(?:watercourses?|streams?|rivers?|woodland|grassland|wetland|marsh|coast)[^.]*?\./i', $response, $matches)) {
    $habitat = strip_tags($matches[0]);
    $habitat = html_entity_decode($habitat, ENT_QUOTES | ENT_HTML5);
    $habitat = preg_replace('/\s+/', ' ', $habitat);
    $result['habitat'] = trim($habitat);
    echo "Habitat: " . $result['habitat'] . "\n";
} else {
    echo "Habitat: NOT FOUND\n";
}

echo "\nResult has latin_name: " . (isset($result['latin_name']) ? 'YES' : 'NO') . "\n";
