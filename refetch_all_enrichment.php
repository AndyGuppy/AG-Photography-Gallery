<?php
require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
use ImageGalleryCMS\Database\Repository\EnrichmentRepository;

$db = Connection::getInstance();
$enrichmentService = new WebEnrichmentService($db);
$enrichmentRepo = new EnrichmentRepository($db);

try {
    // Get all unique common names from media table
    $stmt = $db->prepare("
        SELECT DISTINCT m.common_name, m.id
        FROM media m
        WHERE m.common_name IS NOT NULL 
        AND m.common_name != ''
        ORDER BY m.common_name
    ");
    $stmt->execute();
    $species = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($species) . " unique species to process\n";
    echo str_repeat("=", 60) . "\n\n";
    
    $processed = 0;
    $updated = 0;
    $failed = 0;
    
    // Group by common name to avoid duplicate fetches
    $uniqueSpecies = [];
    foreach ($species as $item) {
        $uniqueSpecies[$item['common_name']] = true;
    }
    
    foreach (array_keys($uniqueSpecies) as $commonName) {
        $processed++;
        echo "[{$processed}/" . count($uniqueSpecies) . "] Processing: {$commonName}\n";
        
        try {
            // Fetch fresh enrichment data
            $enrichmentData = $enrichmentService->enrichByCommonName($commonName);
            
            // Get all media IDs for this species
            $stmt = $db->prepare("SELECT id FROM media WHERE common_name = ?");
            $stmt->execute([$commonName]);
            $mediaIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Update enrichment data for each media item
            foreach ($mediaIds as $mediaId) {
                // Check if enrichment exists
                $existing = $enrichmentRepo->findByMediaId($mediaId);
                
                if ($existing) {
                    // Update existing enrichment
                    $enrichmentRepo->update($mediaId, [
                        'description' => $enrichmentData->description,
                        'latin_name' => $enrichmentData->latinName,
                        'uk_distribution' => $enrichmentData->ukDistribution,
                        'similar_species' => $enrichmentData->similarSpecies,
                        'sexual_differences' => $enrichmentData->sexualDifferences,
                        'breeding_season' => $enrichmentData->breedingSeason,
                        'habitat' => $enrichmentData->habitat,
                        'location' => $enrichmentData->location,
                        'historical_info' => $enrichmentData->historicalInfo
                    ]);
                } else {
                    // Insert new enrichment
                    $enrichmentRepo->insert($mediaId, $enrichmentData);
                }
            }
            
            // Display what was found
            $fields = [];
            if ($enrichmentData->latinName) $fields[] = "Latin: {$enrichmentData->latinName}";
            if ($enrichmentData->breedingSeason) $fields[] = "Breeding: {$enrichmentData->breedingSeason}";
            if ($enrichmentData->sexualDifferences) {
                $preview = substr($enrichmentData->sexualDifferences, 0, 50);
                $fields[] = "Sexual Diff: {$preview}...";
            }
            if ($enrichmentData->ukDistribution) $fields[] = "UK Dist: Yes";
            if ($enrichmentData->habitat) $fields[] = "Habitat: Yes";
            
            if (!empty($fields)) {
                echo "  ✓ Updated " . count($mediaIds) . " image(s): " . implode(", ", $fields) . "\n";
                $updated++;
            } else {
                echo "  ⚠ No enrichment data found\n";
            }
            
            // Small delay to be respectful to APIs
            usleep(500000); // 0.5 second delay
            
        } catch (Exception $e) {
            echo "  ✗ Error: " . $e->getMessage() . "\n";
            $failed++;
        }
        
        echo "\n";
    }
    
    echo str_repeat("=", 60) . "\n";
    echo "SUMMARY:\n";
    echo "  Total species: " . count($uniqueSpecies) . "\n";
    echo "  Successfully updated: {$updated}\n";
    echo "  Failed: {$failed}\n";
    echo "  Total images updated: " . count($species) . "\n";
    echo "\n✓ Enrichment data refresh complete!\n";
    
} catch (Exception $e) {
    echo "✗ Fatal error: " . $e->getMessage() . "\n";
    exit(1);
}
