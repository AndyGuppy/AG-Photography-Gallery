<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
use ImageGalleryCMS\Database\Connection;

/**
 * Property 15: Enrichment query execution
 * 
 * For any uploaded image with a common name, the Web_Enrichment_Service 
 * should query web sources for information.
 * 
 * Validates: Requirements 3.1
 */
class EnrichmentQueryPropertyTest extends PHPUnit\Framework\TestCase
{
    use TestTrait;

    private PDO $db;
    private WebEnrichmentService $service;

    protected function setUp(): void
    {
        $this->db = Connection::getInstance();
        $this->service = new WebEnrichmentService($this->db);
        
        // Clear cache before tests
        $this->db->exec("DELETE FROM enrichment_cache");
    }

    /**
     * @test
     * Feature: image-gallery-cms, Property 15: Enrichment query execution
     */
    public function testEnrichmentQueryExecution()
    {
        $this->forAll(
            Generator::elements([
                'London',
                'Edinburgh Castle',
                'Lake District',
                'Stonehenge',
                'Big Ben',
                'Tower Bridge',
                'Westminster Abbey',
                'York Minster'
            ])
        )
        ->then(function ($commonName) {
            // Execute enrichment query
            $result = $this->service->enrichByCommonName($commonName);

            // Verify that enrichment was attempted
            $this->assertInstanceOf(
                'ImageGalleryCMS\Enrichment\EnrichmentData',
                $result,
                "Enrichment should return EnrichmentData object for: {$commonName}"
            );

            // Verify fetchedAt is set
            $this->assertInstanceOf(
                'DateTime',
                $result->fetchedAt,
                "Enrichment should have fetchedAt timestamp"
            );

            // For well-known UK locations, we expect some data
            // (though API failures are acceptable)
            if ($result->hasData()) {
                // If we got data, verify it's reasonable
                if ($result->description !== null) {
                    $this->assertGreaterThan(
                        10,
                        strlen($result->description),
                        "Description should be meaningful if present"
                    );
                }

                if ($result->location !== null) {
                    $this->assertGreaterThan(
                        3,
                        strlen($result->location),
                        "Location should be meaningful if present"
                    );
                }

                if ($result->sourceUrl !== null) {
                    $this->assertStringStartsWith(
                        'http',
                        $result->sourceUrl,
                        "Source URL should be valid HTTP(S) URL"
                    );
                }
            }

            // Verify caching works - second call should be instant
            $startTime = microtime(true);
            $cachedResult = $this->service->enrichByCommonName($commonName);
            $duration = microtime(true) - $startTime;

            $this->assertLessThan(
                0.1,
                $duration,
                "Cached enrichment should be very fast (< 100ms)"
            );

            // Cached result should match original
            $this->assertEquals(
                $result->description,
                $cachedResult->description,
                "Cached description should match original"
            );
        });
    }

    /**
     * @test
     * Test that enrichment handles unknown terms gracefully
     */
    public function testEnrichmentHandlesUnknownTerms()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                // Generate random gibberish that won't match anything
                return 'xyz_' . md5($str) . '_abc';
            })
        )
        ->then(function ($unknownTerm) {
            // Execute enrichment query
            $result = $this->service->enrichByCommonName($unknownTerm);

            // Should return EnrichmentData even if no data found
            $this->assertInstanceOf(
                'ImageGalleryCMS\Enrichment\EnrichmentData',
                $result,
                "Enrichment should return EnrichmentData even for unknown terms"
            );

            // Should have fetchedAt timestamp
            $this->assertInstanceOf(
                'DateTime',
                $result->fetchedAt,
                "Enrichment should have fetchedAt timestamp even for unknown terms"
            );

            // For unknown terms, we expect no data (but no errors)
            // This is acceptable behavior
        });
    }

    protected function tearDown(): void
    {
        // Clean up cache
        $this->db->exec("DELETE FROM enrichment_cache");
    }
}
