<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Exif\ExifData;
use ImageGalleryCMS\Exif\GpsCoordinates;
use ImageGalleryCMS\Enrichment\EnrichmentData;
use ImageGalleryCMS\Sharpness\SharpnessResult;

/**
 * Property 22: Metadata retrieval completeness
 * 
 * For any image selection, all associated metadata (EXIF, enrichment, sharpness) 
 * should be retrieved and returned.
 * 
 * **Validates: Requirements 6.2**
 */
class MetadataRetrievalPropertyTest extends PHPUnit\Framework\TestCase
{
    use TestTrait;

    private PDO $db;
    private MetadataDatabase $metadataDb;
    private array $testMediaIds = [];

    protected function setUp(): void
    {
        $this->db = Connection::getInstance();
        $this->metadataDb = new MetadataDatabase($this->db);
        
        // Clear test data
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-metadata-%'");
    }

    protected function tearDown(): void
    {
        // Clean up test data
        foreach ($this->testMediaIds as $mediaId) {
            try {
                $this->metadataDb->deleteMedia($mediaId);
            } catch (Exception $e) {
                // Ignore errors during cleanup
            }
        }
        $this->testMediaIds = [];
    }

    /**
     * @test
     * Feature: image-gallery-cms, Property 22: Metadata retrieval completeness
     */
    public function testMetadataRetrievalCompleteness()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return substr($str, 0, 50) ?: 'test-image';
            }),
            Generator::choose(1, 10000000), // file_size
            Generator::elements(['image/jpeg', 'image/png', 'image/gif']),
            Generator::bool(), // has_exif
            Generator::bool(), // has_enrichment
            Generator::bool()  // has_sharpness
        )->then(function ($commonName, $fileSize, $mimeType, $hasExif, $hasEnrichment, $hasSharpness) {
            // Sanitize common name
            $commonName = trim($commonName);
            if (empty($commonName)) {
                $commonName = 'test-image';
            }

            // Create test media record
            $mediaId = $this->createTestMedia($commonName, $fileSize, $mimeType);
            $this->testMediaIds[] = $mediaId;

            // Add metadata based on flags
            if ($hasExif) {
                $this->addTestExifData($mediaId);
            }
            if ($hasEnrichment) {
                $this->addTestEnrichmentData($mediaId);
            }
            if ($hasSharpness) {
                $this->addTestSharpnessData($mediaId);
            }

            // Retrieve media with all metadata
            $media = $this->metadataDb->getMediaById($mediaId);
            
            // Property: Media record should always be retrievable
            $this->assertNotNull($media, "Media record should be retrievable");
            $this->assertEquals($mediaId, $media->id);
            $this->assertEquals($commonName, $media->commonName);

            // Retrieve EXIF data
            $exifData = $this->metadataDb->getExifDataByMediaId($mediaId);
            if ($hasExif) {
                $this->assertNotNull($exifData, "EXIF data should be retrievable when it exists");
            } else {
                $this->assertNull($exifData, "EXIF data should be null when it doesn't exist");
            }

            // Retrieve enrichment data
            $enrichmentData = $this->metadataDb->getEnrichmentDataByMediaId($mediaId);
            if ($hasEnrichment) {
                $this->assertNotNull($enrichmentData, "Enrichment data should be retrievable when it exists");
            } else {
                $this->assertNull($enrichmentData, "Enrichment data should be null when it doesn't exist");
            }

            // Retrieve sharpness data
            $sharpnessData = $this->metadataDb->getSharpnessAnalysisByMediaId($mediaId);
            if ($hasSharpness) {
                $this->assertNotNull($sharpnessData, "Sharpness data should be retrievable when it exists");
            } else {
                $this->assertNull($sharpnessData, "Sharpness data should be null when it doesn't exist");
            }
        });
    }

    private function createTestMedia($commonName, $fileSize, $mimeType)
    {
        $mediaId = 'test-metadata-' . bin2hex(random_bytes(8));
        $originalPath = "/uploads/media/{$commonName}/{$mediaId}.jpg";
        $thumbnailPath = "/uploads/media/{$commonName}/thumb_{$mediaId}.jpg";

        $stmt = $this->db->prepare("
            INSERT INTO media (id, common_name, original_path, thumbnail_path, file_size, mime_type, width, height, uploaded_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$mediaId, $commonName, $originalPath, $thumbnailPath, $fileSize, $mimeType, 1920, 1080]);

        return $mediaId;
    }

    private function addTestExifData($mediaId)
    {
        $stmt = $this->db->prepare("
            INSERT INTO exif_data (media_id, camera_make, camera_model, date_taken, exposure_time, f_number, iso, focal_length, gps_latitude, gps_longitude)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $mediaId,
            'Canon',
            'EOS 5D Mark IV',
            '2024-01-15 10:30:00',
            '1/500',
            'f/5.6',
            400,
            '70mm',
            55.9533,
            -3.1883
        ]);
    }

    private function addTestEnrichmentData($mediaId)
    {
        $stmt = $this->db->prepare("
            INSERT INTO enrichment_data (media_id, species_description, location_info, source_url)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $mediaId,
            'Test species description',
            'Test location information',
            'https://en.wikipedia.org/wiki/Test'
        ]);
    }

    private function addTestSharpnessData($mediaId)
    {
        $stmt = $this->db->prepare("
            INSERT INTO sharpness_analysis (media_id, sharpness_score, classification, was_sharpened, sharpened_path)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $mediaId,
            75.5,
            'sharp',
            0,
            null
        ]);
    }
}
