<?php
require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
use ImageGalleryCMS\Database\Repository\EnrichmentRepository;

$db = Connection::getInstance();
$enrichmentService = new WebEnrichmentService($db);
$enrichmentRepo = new EnrichmentRepository($db);

$mediaId = '5d2eb361-6179-48e5-beb2-903d76766983';
$commonName = 'Eurasian Wigeon';

echo "Fetching enrichment for: $commonName\n\n";

// Fetch enrichment data
$enrichmentData = $enrichmentService->enrichByCommonName($commonName);

echo "Description: " . ($enrichmentData->description ?? 'NULL') . "\n";
echo "Latin Name: " . ($enrichmentData->latinName ?? 'NULL') . "\n";
echo "UK Distribution: " . ($enrichmentData->ukDistribution ?? 'NULL') . "\n";
echo "Similar Species: " . ($enrichmentData->similarSpecies ?? 'NULL') . "\n";
echo "Breeding Season: " . ($enrichmentData->breedingSeason ?? 'NULL') . "\n";
echo "Habitat: " . ($enrichmentData->habitat ?? 'NULL') . "\n\n";

// Check if enrichment data already exists
$existing = $enrichmentRepo->findByMediaId($mediaId);

if ($existing) {
    echo "Updating existing enrichment data...\n";
    $enrichmentRepo->update($mediaId, [
        'description' => $enrichmentData->description,
        'latin_name' => $enrichmentData->latinName,
        'uk_distribution' => $enrichmentData->ukDistribution,
        'similar_species' => $enrichmentData->similarSpecies,
        'breeding_season' => $enrichmentData->breedingSeason,
        'habitat' => $enrichmentData->habitat
    ]);
} else {
    echo "Inserting new enrichment data...\n";
    $enrichmentRepo->insert($mediaId, $enrichmentData);
}

echo "Done!\n";
