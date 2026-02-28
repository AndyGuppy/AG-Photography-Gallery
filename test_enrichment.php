<?php
/**
 * Test script for automatic species enrichment
 * 
 * This script demonstrates how the WebEnrichmentService automatically
 * fetches species information from Wikipedia including:
 * - Latin name
 * - UK distribution
 * - Similar species
 * - Breeding season
 * - Habitat
 */

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;

$db = Connection::getInstance();
$enrichmentService = new WebEnrichmentService($db);

// Test with common UK wildlife species
$testSpecies = [
    'Eurasian Jay',
    'European Robin',
    'Red Fox',
    'Grey Squirrel',
    'Common Buzzard'
];

echo "==============================================\n";
echo "Testing Automatic Species Enrichment\n";
echo "==============================================\n\n";

foreach ($testSpecies as $species) {
    echo "Fetching data for: $species\n";
    echo str_repeat('-', 50) . "\n";
    
    try {
        $enrichmentData = $enrichmentService->enrichByCommonName($species);
        
        if ($enrichmentData->hasData()) {
            echo "✓ Data found!\n\n";
            
            if ($enrichmentData->latinName) {
                echo "Latin Name: {$enrichmentData->latinName}\n";
            }
            
            if ($enrichmentData->description) {
                echo "\nDescription:\n" . wordwrap($enrichmentData->description, 70) . "\n";
            }
            
            if ($enrichmentData->ukDistribution) {
                echo "\nUK Distribution:\n" . wordwrap($enrichmentData->ukDistribution, 70) . "\n";
            }
            
            if ($enrichmentData->habitat) {
                echo "\nHabitat:\n" . wordwrap($enrichmentData->habitat, 70) . "\n";
            }
            
            if ($enrichmentData->similarSpecies) {
                echo "\nSimilar Species:\n" . wordwrap($enrichmentData->similarSpecies, 70) . "\n";
            }
            
            if ($enrichmentData->breedingSeason) {
                echo "\nBreeding Season: {$enrichmentData->breedingSeason}\n";
            }
            
            if ($enrichmentData->sourceUrl) {
                echo "\nSource: {$enrichmentData->sourceUrl}\n";
            }
        } else {
            echo "✗ No data found\n";
        }
        
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
    
    echo "\n" . str_repeat('=', 50) . "\n\n";
}

echo "Test completed!\n";
echo "\nNote: The enrichment service caches results for 30 days.\n";
echo "To test again with fresh data, clear the enrichment_cache table.\n";
