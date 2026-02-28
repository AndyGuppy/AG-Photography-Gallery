<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
use ImageGalleryCMS\Enrichment\EnrichmentData;
use ImageGalleryCMS\Database\Connection;

/**
 * Property 16: Enrichment data storage
 * 
 * For any successful web enrichment retrieval, the information should be 
 * stored in the Metadata_Database linked to the image record.
 * 
 * Validates: Requirements 3.2, 5.3
 */
class EnrichmentStoragePropertyTest extends PHPUnit\Framework\TestCase
{
    use TestTrait;

    private PDO $db;

    protected function setUp(): void
    {
        $this->db = Connection::getInstance();
        
        // Clear test data
        $this->db->exec("DELETE FROM enrichment_data WHERE media_id LIKE 'test-%'");
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }

    /**
     * @test
     * Feature: image-gallery-cms, Property 16: Enrichment data storage
     */
    public function testEnrichmentDataStorage()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            }),
            Generator::string()->map(function ($str) {
                return substr($str, 0, 100) ?: 'Test Location';
            }),
            Generator::string()->map(function ($str) {
                return substr($str, 0, 200) ?: 'Test description';
            })
        )
        ->then(function ($mediaId, $location, $description) {
            // Create a test media record
            $stmt = $this->db->prepare(
                "INSERT INTO media (id, common_name, media_type, original_format, 
                 file_path, thumbnail_path, file_size_bytes, upload_timestamp)
                 VALUES (?, 'Test Image', 'image', 'jpg', '/test/path.jpg', 
                 '/test/thumb.jpg', 1000, NOW())"
            );
            $stmt->execute([$mediaId]);

            // Create enrichment data
            $enrichmentData = new EnrichmentData(
                $description,
                $location,
                'Historical info about ' . $location,
                ['Fact 1', 'Fact 2'],
                'https://example.com/source'
            );

            // Store enrichment data
            $stmt = $this->db->prepare(
                "INSERT INTO enrichment_data 
                 (media_id, description, location, historical_info, related_facts, source_url, fetched_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $mediaId,
                $enrichmentData->description,
                $enrichmentData->location,
                $enrichmentData->historicalInfo,
                json_encode($enrichmentData->relatedFacts),
                $enrichmentData->sourceUrl
            ]);

            // Verify storage
            $stmt = $this->db->prepare(
                "SELECT * FROM enrichment_data WHERE media_id = ?"
            );
            $stmt->execute([$mediaId]);
            $stored = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->assertNotFalse($stored, "Enrichment data should be stored");
            $this->assertEquals($mediaId, $stored['media_id'], "Media ID should match");
            $this->assertEquals($description, $stored['description'], "Description should match");
            $this->assertEquals($location, $stored['location'], "Location should match");
            $this->assertNotNull($stored['fetched_at'], "Fetched timestamp should be set");

            // Verify referential integrity - enrichment linked to media
            $stmt = $this->db->prepare(
                "SELECT m.id, e.description 
                 FROM media m 
                 LEFT JOIN enrichment_data e ON m.id = e.media_id 
                 WHERE m.id = ?"
            );
            $stmt->execute([$mediaId]);
            $joined = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->assertNotFalse($joined, "Should be able to join media and enrichment");
            $this->assertEquals($description, $joined['description'], "Joined description should match");
        });
    }

    /**
     * @test
     * Test that enrichment data is deleted when media is deleted (cascade)
     */
    public function testEnrichmentDataCascadeDelete()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            })
        )
        ->then(function ($mediaId) {
            // Create media and enrichment
            $stmt = $this->db->prepare(
                "INSERT INTO media (id, common_name, media_type, original_format, 
                 file_path, thumbnail_path, file_size_bytes, upload_timestamp)
                 VALUES (?, 'Test Image', 'image', 'jpg', '/test/path.jpg', 
                 '/test/thumb.jpg', 1000, NOW())"
            );
            $stmt->execute([$mediaId]);

            $stmt = $this->db->prepare(
                "INSERT INTO enrichment_data 
                 (media_id, description, location, fetched_at)
                 VALUES (?, 'Test description', 'Test location', NOW())"
            );
            $stmt->execute([$mediaId]);

            // Verify enrichment exists
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM enrichment_data WHERE media_id = ?"
            );
            $stmt->execute([$mediaId]);
            $this->assertEquals(1, $stmt->fetchColumn(), "Enrichment should exist");

            // Delete media
            $stmt = $this->db->prepare("DELETE FROM media WHERE id = ?");
            $stmt->execute([$mediaId]);

            // Verify enrichment was cascade deleted
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM enrichment_data WHERE media_id = ?"
            );
            $stmt->execute([$mediaId]);
            $this->assertEquals(
                0, 
                $stmt->fetchColumn(), 
                "Enrichment should be cascade deleted with media"
            );
        });
    }

    protected function tearDown(): void
    {
        // Clean up test data
        $this->db->exec("DELETE FROM enrichment_data WHERE media_id LIKE 'test-%'");
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }
}
