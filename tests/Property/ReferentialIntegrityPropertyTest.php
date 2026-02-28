<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Database\MediaRecord;
use ImageGalleryCMS\Exif\ExifData;
use ImageGalleryCMS\Exif\GpsCoordinates;
use ImageGalleryCMS\Enrichment\EnrichmentData;
use ImageGalleryCMS\Sharpness\SharpnessResult;

/**
 * Property 9: Referential integrity
 * 
 * For any image deletion, all associated metadata (EXIF, enrichment, 
 * sharpness analysis) should be automatically deleted from the database.
 * 
 * Validates: Requirements 5.4
 */
class ReferentialIntegrityPropertyTest extends PHPUnit\Framework\TestCase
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
     * Feature: image-gallery-cms, Property 9: Referential integrity
     */
    public function testReferentialIntegrityCascadeDelete()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            })
        )
        ->then(function ($mediaId) {
            // Create media record
            $record = new MediaRecord(
                $mediaId,
                'Test Image',
                'image',
                'jpg',
                '/test/path.jpg',
                '/test/thumb.jpg',
                10000
            );
            $this->metadataDb->insertMedia($record);

            // Add EXIF data
            $exifData = new ExifData();
            $exifData->cameraMake = 'Canon';
            $exifData->cameraModel = 'EOS 5D';
            $exifData->iso = 400;
            $exifData->gps = new GpsCoordinates(51.5074, -0.1278, 10.0);
            $this->metadataDb->insertExifData($mediaId, $exifData);

            // Add enrichment data
            $enrichmentData = new EnrichmentData(
                'Test description',
                'London, UK',
                'Historical info'
            );
            $this->metadataDb->insertEnrichmentData($mediaId, $enrichmentData);

            // Add sharpness analysis
            $sharpnessResult = new SharpnessResult(65.5, false, 'moderate');
            $this->metadataDb->insertSharpnessAnalysis($mediaId, $sharpnessResult);

            // Verify all metadata exists
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM exif_data WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(1, $stmt->fetchColumn(), "EXIF data should exist");

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM enrichment_data WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(1, $stmt->fetchColumn(), "Enrichment data should exist");

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM sharpness_analysis WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(1, $stmt->fetchColumn(), "Sharpness analysis should exist");

            // Delete media
            $deleted = $this->metadataDb->deleteMedia($mediaId);
            $this->assertTrue($deleted, "Media deletion should succeed");

            // Verify all associated metadata was cascade deleted
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM exif_data WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(
                0, 
                $stmt->fetchColumn(), 
                "EXIF data should be cascade deleted"
            );

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM enrichment_data WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(
                0, 
                $stmt->fetchColumn(), 
                "Enrichment data should be cascade deleted"
            );

            $stmt = $this->db->prepare("SELECT COUNT(*) FROM sharpness_analysis WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(
                0, 
                $stmt->fetchColumn(), 
                "Sharpness analysis should be cascade deleted"
            );

            // Verify media itself is deleted
            $retrieved = $this->metadataDb->getMediaById($mediaId);
            $this->assertNull($retrieved, "Media record should be deleted");
        });
    }

    /**
     * @test
     * Test that audit log entries are also cascade deleted
     */
    public function testAuditLogCascadeDelete()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            })
        )
        ->then(function ($mediaId) {
            // Create media
            $record = new MediaRecord(
                $mediaId,
                'Test Image',
                'image',
                'jpg',
                '/test/path.jpg',
                '/test/thumb.jpg',
                10000
            );
            $this->metadataDb->insertMedia($record);

            // Create audit log entries
            $this->metadataDb->logAuditEntry($mediaId, 'create', 'common_name', null, 'Test Image');
            $this->metadataDb->logAuditEntry($mediaId, 'update', 'common_name', 'Test Image', 'Updated Image');

            // Verify audit entries exist
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM audit_log WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(2, $stmt->fetchColumn(), "Audit entries should exist");

            // Delete media
            $this->metadataDb->deleteMedia($mediaId);

            // Verify audit entries were cascade deleted
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM audit_log WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(
                0, 
                $stmt->fetchColumn(), 
                "Audit log entries should be cascade deleted"
            );
        });
    }

    /**
     * @test
     * Test that adjustment data is cascade deleted
     */
    public function testAdjustmentDataCascadeDelete()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            })
        )
        ->then(function ($mediaId) {
            // Create media
            $record = new MediaRecord(
                $mediaId,
                'Test Image',
                'image',
                'jpg',
                '/test/path.jpg',
                '/test/thumb.jpg',
                10000
            );
            $this->metadataDb->insertMedia($record);

            // Add adjustment data
            $params = new \ImageGalleryCMS\Adjustment\AdjustmentParameters();
            $params->contrast = 10.0;
            $params->brightness = 5.0;
            $params->saturation = 0.0;
            $params->gamma = 1.0;
            $params->sharpness = 0.0;
            $this->metadataDb->insertAdjustmentData($mediaId, $params, true, true);

            // Verify adjustment data exists
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM adjustment_data WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(1, $stmt->fetchColumn(), "Adjustment data should exist");

            // Delete media
            $this->metadataDb->deleteMedia($mediaId);

            // Verify adjustment data was cascade deleted
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM adjustment_data WHERE media_id = ?");
            $stmt->execute([$mediaId]);
            $this->assertEquals(
                0, 
                $stmt->fetchColumn(), 
                "Adjustment data should be cascade deleted"
            );
        });
    }

    protected function tearDown(): void
    {
        // Clean up test data
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }
}
