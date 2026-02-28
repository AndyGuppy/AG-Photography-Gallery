<?php
// Test what Wikipedia API actually returns

$term = 'Tufted Duck';
$url = 'https://en.wikipedia.org/w/api.php?' . http_build_query([
    'action' => 'query',
    'format' => 'json',
    'prop' => 'extracts|info',
    'explaintext' => true,
    'exsectionformat' => 'plain',
    'titles' => $term,
    'redirects' => 1
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_USERAGENT, 'ImageGalleryCMS/1.0');

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
$page = reset($data['query']['pages']);

$fullText = $page['extract'] ?? 'No extract found';

echo "=== FULL TEXT LENGTH: " . strlen($fullText) . " ===\n\n";
echo substr($fullText, 0, 2000);
echo "\n\n... (truncated) ...\n\n";
echo substr($fullText, -500);
echo "\n\n=== END ===\n";

