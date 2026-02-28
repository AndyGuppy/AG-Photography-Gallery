<?php
require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
use ImageGalleryCMS\Database\Repository\EnrichmentRepository;

$db = Connection::getInstance();
$enrichmentService = new WebEnrichmentService($db);
$enrichmentRepo = new EnrichmentRepository($db);

// Get all dipper images
$stmt = $db->prepare("SELECT id, common_name FROM media WHERE common_name LIKE '%Dipper%'");
$stmt->execute();
$dippers = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($dippers) . " dipper images\n\n";

foreach ($dippers as $dipper) {
    $mediaId = $dipper['id'];
    $commonName = 'Dipper'; // Use simple name for BTO
    
    echo "Processing: $commonName (ID: $mediaId)\n";
    
    // Fetch enrichment data
    $enrichmentData = $enrichmentService->enrichByCommonName($commonName);
    
    echo "  Latin Name: " . ($enrichmentData->latinName ?? 'NULL') . "\n";
    echo "  UK Distribution: " . ($enrichmentData->ukDistribution ?? 'NULL') . "\n";
    echo "  Similar Species: " . ($enrichmentData->similarSpecies ?? 'NULL') . "\n";
    echo "  Breeding Season: " . ($enrichmentData->breedingSeason ?? 'NULL') . "\n";
    echo "  Habitat: " . ($enrichmentData->habitat ?? 'NULL') . "\n";
    
    // Check if enrichment data already exists
    $existing = $enrichmentRepo->findByMediaId($mediaId);
    
    if ($existing) {
        echo "  Updating existing enrichment...\n";
        $enrichmentRepo->update($mediaId, [
            'description' => $enrichmentData->description,
            'latin_name' => $enrichmentData->latinName,
            'uk_distribution' => $enrichmentData->ukDistribution,
            'similar_species' => $enrichmentData->similarSpecies,
            'breeding_season' => $enrichmentData->breedingSeason,
            'habitat' => $enrichmentData->habitat
        ]);
    } else {
        echo "  Inserting new enrichment...\n";
        $enrichmentRepo->insert($mediaId, $enrichmentData);
    }
    
    echo "  Done!\n\n";
}

echo "All dippers updated!\n";
