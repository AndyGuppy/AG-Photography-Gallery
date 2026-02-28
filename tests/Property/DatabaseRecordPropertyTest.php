<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Database\MediaRecord;

/**
 * Property 8: Database record creation
 * 
 * For any successfully uploaded image, a database record should be created 
 * containing common name, file path, upload timestamp, and format information.
 * 
 * Validates: Requirements 5.1, 9.10
 */
class DatabaseRecordPropertyTest extends PHPUnit\Framework\TestCase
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
     * Feature: image-gallery-cms, Property 8: Database record creation
     */
    public function testDatabaseRecordCreation()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            }),
            Generator::string()->map(function ($str) {
                return substr($str, 0, 100) ?: 'Test Image';
            }),
            Generator::elements(['jpg', 'png', 'gif', 'webp']),
            Generator::choose(1000, 50000000)
        )
        ->then(function ($mediaId, $commonName, $format, $fileSize) {
            // Create media record
            $record = new MediaRecord(
                $mediaId,
                $commonName,
                'image',
                $format,
                "/uploads/media/{$commonName}/{$mediaId}.{$format}",
                "/uploads/media/{$commonName}/{$mediaId}_thumb.jpg",
                $fileSize
            );

            // Insert record
            $insertedId = $this->metadataDb->insertMedia($record);

            $this->assertEquals(
                $mediaId,
                $insertedId,
                "Inserted ID should match provided ID"
            );

            // Retrieve and verify
            $retrieved = $this->metadataDb->getMediaById($mediaId);

            $this->assertNotNull($retrieved, "Record should be retrievable");
            $this->assertEquals($commonName, $retrieved->commonName, "Common name should match");
            $this->assertEquals($format, $retrieved->originalFormat, "Format should match");
            $this->assertEquals($fileSize, $retrieved->fileSizeBytes, "File size should match");
            $this->assertInstanceOf('DateTime', $retrieved->uploadTimestamp, "Upload timestamp should be set");
            $this->assertEquals('image', $retrieved->mediaType, "Media type should be image");
        });
    }

    /**
     * @test
     * Test that all required fields are stored correctly
     */
    public function testAllRequiredFieldsStored()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            })
        )
        ->then(function ($mediaId) {
            $record = new MediaRecord(
                $mediaId,
                'Test Common Name',
                'image',
                'jpg',
                '/test/path.jpg',
                '/test/thumb.jpg',
                12345,
                '/test/sharpened.jpg',
                '/test/adjusted.jpg',
                true,
                false,
                new DateTime('2024-01-15 10:30:00'),
                1920,
                1080,
                null
            );

            $this->metadataDb->insertMedia($record);
            $retrieved = $this->metadataDb->getMediaById($mediaId);

            // Verify all fields
            $this->assertEquals('Test Common Name', $retrieved->commonName);
            $this->assertEquals('image', $retrieved->mediaType);
            $this->assertEquals('jpg', $retrieved->originalFormat);
            $this->assertEquals('/test/path.jpg', $retrieved->filePath);
            $this->assertEquals('/test/thumb.jpg', $retrieved->thumbnailPath);
            $this->assertEquals('/test/sharpened.jpg', $retrieved->sharpenedPath);
            $this->assertEquals('/test/adjusted.jpg', $retrieved->adjustedPath);
            $this->assertTrue($retrieved->useSharpened);
            $this->assertFalse($retrieved->useAdjusted);
            $this->assertEquals(12345, $retrieved->fileSizeBytes);
            $this->assertEquals(1920, $retrieved->width);
            $this->assertEquals(1080, $retrieved->height);
            $this->assertNull($retrieved->durationSeconds);
        });
    }

    protected function tearDown(): void
    {
        // Clean up test data
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }
}
