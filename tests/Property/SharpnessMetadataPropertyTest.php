<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Database\MediaRecord;
use ImageGalleryCMS\Sharpness\SharpnessResult;

/**
 * Property 14: Sharpness metadata storage
 * 
 * For any analyzed image, the sharpness score, quality rating, and 
 * sharpening details should be stored in the database.
 * 
 * Validates: Requirements 2A.7
 */
class SharpnessMetadataPropertyTest extends PHPUnit\Framework\TestCase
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
     * Feature: image-gallery-cms, Property 14: Sharpness metadata storage
     */
    public function testSharpnessMetadataStorage()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            }),
            Generator::float()->map(function ($f) {
                return abs($f) % 100; // 0-100 range
            }),
            Generator::elements(['sharp', 'moderate', 'blurry']),
            Generator::bool(),
            Generator::float()->map(function ($f) {
                return abs($f) % 2; // 0-2 range for strength
            })
        )
        ->then(function ($mediaId, $score, $quality, $sharpeningApplied, $strength) {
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

            // Create sharpness result
            $needsSharpening = $score < 40;
            $sharpnessResult = new SharpnessResult($score, $needsSharpening, $quality);

            // Store sharpness analysis
            $inserted = $this->metadataDb->insertSharpnessAnalysis(
                $mediaId, 
                $sharpnessResult, 
                $sharpeningApplied,
                $sharpeningApplied ? $strength : null
            );

            $this->assertTrue($inserted, "Sharpness analysis should be inserted");

            // Retrieve and verify
            $stmt = $this->db->prepare(
                "SELECT * FROM sharpness_analysis WHERE media_id = ?"
            );
            $stmt->execute([$mediaId]);
            $stored = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->assertNotFalse($stored, "Sharpness analysis should be stored");
            $this->assertEquals($mediaId, $stored['media_id'], "Media ID should match");
            $this->assertEquals($score, (float)$stored['sharpness_score'], "Score should match", 0.01);
            $this->assertEquals($quality, $stored['quality_rating'], "Quality rating should match");
            $this->assertEquals($sharpeningApplied, (bool)$stored['sharpening_applied'], "Sharpening applied flag should match");
            
            if ($sharpeningApplied) {
                $this->assertNotNull($stored['sharpening_strength'], "Strength should be set if sharpening applied");
                $this->assertEquals($strength, (float)$stored['sharpening_strength'], "Strength should match", 0.01);
            }

            $this->assertNotNull($stored['analyzed_at'], "Analysis timestamp should be set");
        });
    }

    /**
     * @test
     * Test that sharpness metadata can be retrieved with media
     */
    public function testSharpnessMetadataRetrieval()
    {
        $this->forAll(
            Generator::string()->map(function ($str) {
                return 'test-' . substr(md5($str), 0, 32);
            })
        )
        ->then(function ($mediaId) {
            // Create media and sharpness data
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

            $sharpnessResult = new SharpnessResult(45.5, true, 'moderate');
            $this->metadataDb->insertSharpnessAnalysis($mediaId, $sharpnessResult, true, 1.2);

            // Retrieve with JOIN
            $stmt = $this->db->prepare(
                "SELECT m.*, s.sharpness_score, s.quality_rating, s.sharpening_applied
                 FROM media m
                 LEFT JOIN sharpness_analysis s ON m.id = s.media_id
                 WHERE m.id = ?"
            );
            $stmt->execute([$mediaId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            $this->assertNotFalse($result, "Should retrieve media with sharpness data");
            $this->assertEquals(45.5, (float)$result['sharpness_score'], "Score should be retrievable", 0.01);
            $this->assertEquals('moderate', $result['quality_rating'], "Quality should be retrievable");
            $this->assertTrue((bool)$result['sharpening_applied'], "Sharpening flag should be retrievable");
        });
    }

    protected function tearDown(): void
    {
        // Clean up test data
        $this->db->exec("DELETE FROM media WHERE id LIKE 'test-%'");
    }
}
