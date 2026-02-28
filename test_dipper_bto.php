<?php
require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;

$db = Connection::getInstance();
$service = new WebEnrichmentService($db);

echo "Testing Dipper enrichment with BTO...\n\n";

$data = $service->enrichByCommonName('Dipper');

echo "Description: " . ($data->description ?? 'NULL') . "\n\n";
echo "Latin Name: " . ($data->latinName ?? 'NULL') . "\n";
echo "UK Distribution: " . ($data->ukDistribution ?? 'NULL') . "\n";
echo "Similar Species: " . ($data->similarSpecies ?? 'NULL') . "\n";
echo "Breeding Season: " . ($data->breedingSeason ?? 'NULL') . "\n";
echo "Habitat: " . ($data->habitat ?? 'NULL') . "\n";
echo "Source URL: " . ($data->sourceUrl ?? 'NULL') . "\n";
