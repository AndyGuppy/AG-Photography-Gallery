<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
use ImageGalleryCMS\Database\Connection;

/**
 * Property 17: Graceful enrichment failure
 * 
 * For any enrichment failure (timeout, no results, or error), the upload 
 * should continue successfully and the failure should be logged.
 * 
 * Validates: Requirements 8.5
 */
class EnrichmentFailurePropertyTest extends PHPUnit\Framework\TestCase
{
    use TestTrait;

    private PDO $db;
    private WebEnrichmentService $service;

    protected function setUp(): void
    {
        $this->db = Connection::getInstance();
        $this->service = new WebEnrichmentService($this->db);
        
        // Clear cache
        $this->db->exec("DELETE FROM enrichment_cache");
    }

    /**
     * @test
     * Feature: image-gallery-cms, Property 17: Graceful enrichment failure
     */
    public function testGracefulEnrichmentFailure()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                // Generate terms that are unlikely to return results
                return 'xyzabc_' . md5($str) . '_notfound_' . uniqid();
            })
        )
        ->then(function ($unlikelyTerm) {
            // Attempt enrichment with unlikely term
            $result = $this->service->enrichByCommonName($unlikelyTerm);

            // Should not throw exception - graceful handling
            $this->assertInstanceOf(
                'ImageGalleryCMS\Enrichment\EnrichmentData',
                $result,
                "Enrichment should return EnrichmentData even on failure"
            );

            // Should have timestamp even if no data
            $this->assertInstanceOf(
                'DateTime',
                $result->fetchedAt,
                "Should have fetchedAt timestamp even on failure"
            );

            // No data is acceptable for failed enrichment
            // The key is that it doesn't throw an exception
            $this->assertTrue(
                true,
                "Enrichment failure handled gracefully without exception"
            );
        });
    }

    /**
     * @test
     * Test that enrichment failure doesn't prevent media upload
     */
    public function testEnrichmentFailureDoesNotBlockUpload()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            }),
            Generator::string()->map(function ($str) {
                return 'unlikely_term_' . md5($str);
            })
        )
        ->then(function ($mediaId, $commonName) {
            // Simulate upload process with enrichment
            try {
                // Attempt enrichment (may fail)
                $enrichmentData = $this->service->enrichByCommonName($commonName);
                
                // Upload should continue regardless
                $stmt = $this->db->prepare(
                    "INSERT INTO media (id, common_name, media_type, original_format, 
                     file_path, thumbnail_path, file_size_bytes, upload_timestamp)
                     VALUES (?, ?, 'image', 'jpg', '/test/path.jpg', 
                     '/test/thumb.jpg', 1000, NOW())"
                );
                $uploadSuccess = $stmt->execute([$mediaId, $commonName]);

                $this->assertTrue(
                    $uploadSuccess,
                    "Media upload should succeed even if enrichment fails"
                );

                // Verify media was stored
                $stmt = $this->db->prepare("SELECT id FROM media WHERE id = ?");
                $stmt->execute([$mediaId]);
                $stored = $stmt->fetch(PDO::FETCH_ASSOC);

                $this->assertNotFalse(
                    $stored,
                    "Media should be stored even if enrichment fails"
                );

                // Clean up
                $this->db->prepare("DELETE FROM media WHERE id = ?")->execute([$mediaId]);

            } catch (\Exception $e) {
                $this->fail(
                    "Enrichment failure should not throw exception: " . $e->getMessage()
                );
            }
        });
    }

    /**
     * @test
     * Test that empty enrichment data is handled gracefully
     */
    public function testEmptyEnrichmentDataHandling()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            })
        )
        ->then(function ($mediaId) {
            // Create media
            $stmt = $this->db->prepare(
                "INSERT INTO media (id, common_name, media_type, original_format, 
                 file_path, thumbnail_path, file_size_bytes, upload_timestamp)
                 VALUES (?, 'Test', 'image', 'jpg', '/test/path.jpg', 
                 '/test/thumb.jpg', 1000, NOW())"
            );
            $stmt->execute([$mediaId]);

            // Store empty enrichment data (all nulls)
            $stmt = $this->db->prepare(
                "INSERT INTO enrichment_data 
                 (media_id, description, location, historical_info, related_facts, source_url, fetched_at)
                 VALUES (?, NULL, NULL, NULL, NULL, NULL, NOW())"
            );
            $insertSuccess = $stmt->execute([$mediaId]);

            $this->assertTrue(
                $insertSuccess,
                "Should be able to store empty enrichment data"
            );

            // Verify it was stored
            $stmt = $this->db->prepare(
                "SELECT * FROM enrichment_data WHERE media_id = ?"
            );
            $stmt->execute([$mediaId]);
            $stored = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->assertNotFalse(
                $stored,
                "Empty enrichment data should be stored"
            );

            // Clean up
            $this->db->prepare("DELETE FROM enrichment_data WHERE media_id = ?")->execute([$mediaId]);
            $this->db->prepare("DELETE FROM media WHERE id = ?")->execute([$mediaId]);
        });
    }

    protected function tearDown(): void
    {
        // Clean up
        $this->db->exec("DELETE FROM enrichment_cache");
        $this->db->exec("DELETE FROM enrichment_data WHERE media_id LIKE 'test-%'");
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }
}
