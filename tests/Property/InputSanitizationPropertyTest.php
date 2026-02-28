<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Database\MediaRecord;

/**
 * Property 36: Input sanitization
 * 
 * For any user input used in database operations, the input should be 
 * validated and sanitized to prevent SQL injection.
 * 
 * Validates: Requirements 7.3
 */
class InputSanitizationPropertyTest extends PHPUnit\Framework\TestCase
{
    use TestTrait;

    private PDO $db;
    private MetadataDatabase $metadataDb;

    protected function setUp(): void
    {
        $this->db = Connection::getInstance();
        $this->metadataDb = new MetadataDatabase($this->db);
        
        // Clear test data
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }

    /**
     * @test
     * Feature: image-gallery-cms, Property 36: Input sanitization
     */
    public function testInputSanitizationPreventsSQLInjection()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            }),
            Generator::elements([
                "'; DROP TABLE media; --",
                "' OR '1'='1",
                "admin'--",
                "' UNION SELECT * FROM admin_user--",
                "<script>alert('xss')</script>",
                "../../etc/passwd",
                "'; DELETE FROM media WHERE '1'='1",
                "1' AND 1=1--"
            ])
        )
        ->then(function ($mediaId, $maliciousInput) {
            // Try to insert media with malicious common name
            $record = new MediaRecord(
                $mediaId,
                $maliciousInput, // Potentially malicious input
                'image',
                'jpg',
                '/test/path.jpg',
                '/test/thumb.jpg',
                10000
            );

            // Should not throw exception - prepared statements protect us
            $insertedId = $this->metadataDb->insertMedia($record);
            $this->assertEquals($mediaId, $insertedId, "Insert should succeed with sanitized input");

            // Retrieve and verify the malicious input was stored as-is (not executed)
            $retrieved = $this->metadataDb->getMediaById($mediaId);
            $this->assertNotNull($retrieved, "Record should be retrievable");
            $this->assertEquals(
                $maliciousInput, 
                $retrieved->commonName, 
                "Malicious input should be stored as literal string"
            );

            // Verify database integrity - media table should still exist
            $stmt = $this->db->query("SELECT COUNT(*) FROM media");
            $count = $stmt->fetchColumn();
            $this->assertGreaterThan(0, $count, "Media table should still exist and have records");

            // Verify no SQL injection occurred
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM media WHERE id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(1, $stmt->fetchColumn(), "Exactly one record should exist");
        });
    }

    /**
     * @test
     * Test that search queries are also protected
     */
    public function testSearchQuerySanitization()
    {
        $this->forAll(
            Generator::elements([
                "' OR '1'='1",
                "'; DROP TABLE media; --",
                "admin'--"
            ])
        )
        ->then(function ($maliciousSearch) {
            // Create some test records
            $testId = 'test-' . md5(uniqid());
            $record = new MediaRecord(
                $testId,
                'Legitimate Image',
                'image',
                'jpg',
                '/test/path.jpg',
                '/test/thumb.jpg',
                10000
            );
            $this->metadataDb->insertMedia($record);

            // Search with malicious input
            $criteria = new \ImageGalleryCMS\Database\SearchCriteria([
                'commonName' => $maliciousSearch
            ]);

            // Should not throw exception or return all records
            $results = $this->metadataDb->searchMedia($criteria);

            // Should return empty or only matching records (not all records)
            $this->assertIsArray($results, "Search should return array");
            
            // Verify database integrity
            $stmt = $this->db->query("SELECT COUNT(*) FROM media");
            $totalCount = $stmt->fetchColumn();
            $this->assertGreaterThan(0, $totalCount, "Media table should still exist");

            // If results are returned, they should match the search (unlikely with malicious input)
            foreach ($results as $result) {
                $this->assertInstanceOf(
                    'ImageGalleryCMS\Database\MediaRecord',
                    $result,
                    "Results should be MediaRecord objects"
                );
            }
        });
    }

    /**
     * @test
     * Test that update operations are protected
     */
    public function testUpdateOperationSanitization()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            }),
            Generator::elements([
                "'; DROP TABLE media; --",
                "' OR '1'='1"
            ])
        )
        ->then(function ($mediaId, $maliciousUpdate) {
            // Create record
            $record = new MediaRecord(
                $mediaId,
                'Original Name',
                'image',
                'jpg',
                '/test/path.jpg',
                '/test/thumb.jpg',
                10000
            );
            $this->metadataDb->insertMedia($record);

            // Update with malicious input
            $updated = $this->metadataDb->updateMedia($mediaId, [
                'common_name' => $maliciousUpdate
            ]);

            $this->assertTrue($updated, "Update should succeed");

            // Verify the malicious input was stored as literal string
            $retrieved = $this->metadataDb->getMediaById($mediaId);
            $this->assertEquals(
                $maliciousUpdate,
                $retrieved->commonName,
                "Malicious input should be stored as literal string"
            );

            // Verify database integrity
            $stmt = $this->db->query("SELECT COUNT(*) FROM media");
            $this->assertGreaterThan(0, $stmt->fetchColumn(), "Media table should still exist");
        });
    }

    protected function tearDown(): void
    {
        // Clean up test data
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }
}
