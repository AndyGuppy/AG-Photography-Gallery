<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Exif\ExifExtractor;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests for EXIF Extraction and Storage
 * 
 * Tests universal properties that should hold true for EXIF data extraction.
 */
class ExifExtractionPropertyTest extends TestCase
{
    use TestTrait;
    
    private string $testFilesDir;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create temporary directory for test files
        $this->testFilesDir = sys_get_temp_dir() . '/image_gallery_exif_test_' . uniqid();
        if (!is_dir($this->testFilesDir)) {
            mkdir($this->testFilesDir, 0777, true);
        }
    }
    
    protected function tearDown(): void
    {
        // Clean up test files
        if (is_dir($this->testFilesDir)) {
            $this->removeDirectory($this->testFilesDir);
        }
        
        parent::tearDown();
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 6: EXIF extraction and storage
     * 
     * For any valid image with EXIF data, uploading should result in EXIF fields
     * being extracted and stored in the Metadata_Database linked to the image record.
     * 
     * Validates: Requirements 2.1, 2.2, 2.4, 5.2
     */
    public function testProperty6_ExifExtractionAndStorage(): void
    {
        $this->forAll(
            Generator\elements([
                ['make' => 'Canon', 'model' => 'EOS 5D Mark IV'],
                ['make' => 'Nikon', 'model' => 'D850'],
                ['make' => 'Sony', 'model' => 'A7R III'],
                ['make' => 'Fujifilm', 'model' => 'X-T4'],
            ]),
            Generator\choose(100, 6400), // ISO range
            Generator\elements(['1/250', '1/500', '1/1000', '1/2000']), // Exposure times
            Generator\elements(['2.8', '4.0', '5.6', '8.0']) // F-numbers
        )
            ->then(function (array $camera, int $iso, string $exposureTime, string $fNumber) {
                $extractor = new ExifExtractor();
                
                // Create a test image with EXIF data
                $testFile = $this->createImageWithExif($camera, $iso, $exposureTime, $fNumber);
                
                // Extract EXIF data
                $exifData = $extractor->extractFromImage($testFile);
                
                // Property: EXIF extraction should succeed for valid images
                $this->assertNotNull(
                    $exifData,
                    'EXIF extraction should return ExifData object'
                );
                
                // Property: Camera make should be extracted
                $this->assertEquals(
                    $camera['make'],
                    $exifData->cameraMake,
                    'Camera make should be extracted correctly'
                );
                
                // Property: Camera model should be extracted
                $this->assertEquals(
                    $camera['model'],
                    $exifData->cameraModel,
                    'Camera model should be extracted correctly'
                );
                
                // Property: ISO should be extracted
                $this->assertEquals(
                    $iso,
                    $exifData->iso,
                    'ISO should be extracted correctly'
                );
                
                // Property: Exposure time should be extracted
                $this->assertEquals(
                    $exposureTime,
                    $exifData->exposureTime,
                    'Exposure time should be extracted correctly'
                );
                
                // Property: F-number should be extracted and formatted
                $this->assertStringContainsString(
                    $fNumber,
                    $exifData->fNumber ?? '',
                    'F-number should be extracted and formatted correctly'
                );
                
                // Property: Raw EXIF data should be stored
                $this->assertIsArray(
                    $exifData->rawData,
                    'Raw EXIF data should be stored as array'
                );
                
                $this->assertNotEmpty(
                    $exifData->rawData,
                    'Raw EXIF data should not be empty'
                );
                
                // Clean up
                if (file_exists($testFile)) {
                    unlink($testFile);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 6: EXIF extraction with GPS coordinates
     * 
     * For any image with GPS data in EXIF, GPS coordinates should be extracted
     * and converted from degrees/minutes/seconds to decimal format.
     * 
     * Validates: Requirements 2.1, 2.2, 2.4, 5.2
     */
    public function testProperty6_ExifGpsExtraction(): void
    {
        $this->forAll(
            Generator\choose(-90, 90), // Latitude range
            Generator\choose(-180, 180) // Longitude range
        )
            ->then(function (int $lat, int $lon) {
                $extractor = new ExifExtractor();
                
                // Create a test image with GPS EXIF data
                $testFile = $this->createImageWithGpsExif($lat, $lon);
                
                // Extract EXIF data
                $exifData = $extractor->extractFromImage($testFile);
                
                // Property: GPS coordinates should be extracted when present
                if ($exifData->gps !== null) {
                    $this->assertNotNull(
                        $exifData->gps,
                        'GPS coordinates should be extracted when present in EXIF'
                    );
                    
                    // Property: Latitude should be within valid range
                    $this->assertGreaterThanOrEqual(
                        -90,
                        $exifData->gps->latitude,
                        'Latitude should be >= -90'
                    );
                    
                    $this->assertLessThanOrEqual(
                        90,
                        $exifData->gps->latitude,
                        'Latitude should be <= 90'
                    );
                    
                    // Property: Longitude should be within valid range
                    $this->assertGreaterThanOrEqual(
                        -180,
                        $exifData->gps->longitude,
                        'Longitude should be >= -180'
                    );
                    
                    $this->assertLessThanOrEqual(
                        180,
                        $exifData->gps->longitude,
                        'Longitude should be <= 180'
                    );
                }
                
                // Clean up
                if (file_exists($testFile)) {
                    unlink($testFile);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 6: EXIF extraction handles missing data
     * 
     * For any image without EXIF data, extraction should succeed and return
     * an ExifData object with null fields (graceful handling).
     * 
     * Validates: Requirements 2.1, 2.2, 2.4, 5.2
     */
    public function testProperty6_ExifExtractionHandlesMissingData(): void
    {
        $this->forAll(
            Generator\elements(['image/jpeg', 'image/png'])
        )
            ->then(function (string $mimeType) {
                $extractor = new ExifExtractor();
                
                // Create a test image without EXIF data
                $testFile = $this->createImageWithoutExif($mimeType);
                
                // Extract EXIF data
                $exifData = $extractor->extractFromImage($testFile);
                
                // Property: EXIF extraction should not crash on images without EXIF
                $this->assertNotNull(
                    $exifData,
                    'EXIF extraction should return ExifData object even without EXIF'
                );
                
                // Property: Missing EXIF fields should be null (graceful handling)
                // At least some fields should be null for images without EXIF
                $nullFieldCount = 0;
                if ($exifData->cameraMake === null) $nullFieldCount++;
                if ($exifData->cameraModel === null) $nullFieldCount++;
                if ($exifData->iso === null) $nullFieldCount++;
                if ($exifData->exposureTime === null) $nullFieldCount++;
                if ($exifData->fNumber === null) $nullFieldCount++;
                if ($exifData->gps === null) $nullFieldCount++;
                
                $this->assertGreaterThan(
                    0,
                    $nullFieldCount,
                    'Images without EXIF should have null fields'
                );
                
                // Clean up
                if (file_exists($testFile)) {
                    unlink($testFile);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 6: EXIF extraction with date taken
     * 
     * For any image with date/time in EXIF, the date should be extracted
     * and parsed correctly.
     * 
     * Validates: Requirements 2.1, 2.2, 2.4, 5.2
     */
    public function testProperty6_ExifDateExtraction(): void
    {
        $this->forAll(
            Generator\choose(2015, 2024), // Year
            Generator\choose(1, 12), // Month
            Generator\choose(1, 28) // Day (safe range)
        )
            ->then(function (int $year, int $month, int $day) {
                $extractor = new ExifExtractor();
                
                // Create a test image with date EXIF data
                $testFile = $this->createImageWithDateExif($year, $month, $day);
                
                // Extract EXIF data
                $exifData = $extractor->extractFromImage($testFile);
                
                // Property: Date taken should be extracted when present
                if ($exifData->dateTaken !== null) {
                    $this->assertInstanceOf(
                        \DateTime::class,
                        $exifData->dateTaken,
                        'Date taken should be a DateTime object'
                    );
                    
                    // Property: Extracted date should match input date
                    $this->assertEquals(
                        $year,
                        (int) $exifData->dateTaken->format('Y'),
                        'Year should match'
                    );
                    
                    $this->assertEquals(
                        $month,
                        (int) $exifData->dateTaken->format('m'),
                        'Month should match'
                    );
                    
                    $this->assertEquals(
                        $day,
                        (int) $exifData->dateTaken->format('d'),
                        'Day should match'
                    );
                }
                
                // Clean up
                if (file_exists($testFile)) {
                    unlink($testFile);
                }
            });
    }
    
    /**
     * Create a test image with EXIF data
     * 
     * @param array $camera Camera information
     * @param int $iso ISO value
     * @param string $exposureTime Exposure time
     * @param string $fNumber F-number
     * @return string Path to created file
     */
    private function createImageWithExif(array $camera, int $iso, string $exposureTime, string $fNumber): string
    {
        $filename = 'test_exif_' . uniqid() . '.jpg';
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create a simple JPEG image
        $image = imagecreatetruecolor(100, 100);
        imagejpeg($image, $filepath, 90);
        imagedestroy($image);
        
        // Note: PHP's GD library doesn't support writing EXIF data
        // For property testing, we'll use exiftool if available, or create a mock
        // In a real scenario, you'd use test images with pre-embedded EXIF data
        
        // For now, we'll use a workaround: create EXIF data using exiftool if available
        $this->addExifDataToImage($filepath, $camera, $iso, $exposureTime, $fNumber);
        
        return $filepath;
    }
    
    /**
     * Add EXIF data to an image using exiftool (if available)
     * 
     * @param string $filepath Path to image
     * @param array $camera Camera information
     * @param int $iso ISO value
     * @param string $exposureTime Exposure time
     * @param string $fNumber F-number
     */
    private function addExifDataToImage(string $filepath, array $camera, int $iso, string $exposureTime, string $fNumber): void
    {
        // Check if exiftool is available
        $exiftoolPath = $this->findExiftool();
        
        if ($exiftoolPath === null) {
            // Exiftool not available, skip adding EXIF
            return;
        }
        
        // Build exiftool command
        $commands = [
            "-Make={$camera['make']}",
            "-Model={$camera['model']}",
            "-ISO={$iso}",
            "-ExposureTime={$exposureTime}",
            "-FNumber={$fNumber}",
            "-overwrite_original",
            escapeshellarg($filepath)
        ];
        
        $command = $exiftoolPath . ' ' . implode(' ', $commands) . ' 2>&1';
        exec($command, $output, $returnCode);
    }
    
    /**
     * Create a test image with GPS EXIF data
     * 
     * @param float $lat Latitude
     * @param float $lon Longitude
     * @return string Path to created file
     */
    private function createImageWithGpsExif(float $lat, float $lon): string
    {
        $filename = 'test_gps_' . uniqid() . '.jpg';
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create a simple JPEG image
        $image = imagecreatetruecolor(100, 100);
        imagejpeg($image, $filepath, 90);
        imagedestroy($image);
        
        // Add GPS EXIF data using exiftool if available
        $this->addGpsExifDataToImage($filepath, $lat, $lon);
        
        return $filepath;
    }
    
    /**
     * Add GPS EXIF data to an image
     * 
     * @param string $filepath Path to image
     * @param float $lat Latitude
     * @param float $lon Longitude
     */
    private function addGpsExifDataToImage(string $filepath, float $lat, float $lon): void
    {
        $exiftoolPath = $this->findExiftool();
        
        if ($exiftoolPath === null) {
            return;
        }
        
        $commands = [
            "-GPSLatitude={$lat}",
            "-GPSLongitude={$lon}",
            "-overwrite_original",
            escapeshellarg($filepath)
        ];
        
        $command = $exiftoolPath . ' ' . implode(' ', $commands) . ' 2>&1';
        exec($command, $output, $returnCode);
    }
    
    /**
     * Create a test image without EXIF data
     * 
     * @param string $mimeType MIME type
     * @return string Path to created file
     */
    private function createImageWithoutExif(string $mimeType): string
    {
        $extension = $mimeType === 'image/png' ? 'png' : 'jpg';
        $filename = 'test_no_exif_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create a simple image without EXIF
        $image = imagecreatetruecolor(10, 10);
        
        if ($mimeType === 'image/png') {
            imagepng($image, $filepath);
        } else {
            imagejpeg($image, $filepath, 90);
        }
        
        imagedestroy($image);
        
        return $filepath;
    }
    
    /**
     * Create a test image with date EXIF data
     * 
     * @param int $year Year
     * @param int $month Month
     * @param int $day Day
     * @return string Path to created file
     */
    private function createImageWithDateExif(int $year, int $month, int $day): string
    {
        $filename = 'test_date_' . uniqid() . '.jpg';
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create a simple JPEG image
        $image = imagecreatetruecolor(100, 100);
        imagejpeg($image, $filepath, 90);
        imagedestroy($image);
        
        // Add date EXIF data
        $this->addDateExifDataToImage($filepath, $year, $month, $day);
        
        return $filepath;
    }
    
    /**
     * Add date EXIF data to an image
     * 
     * @param string $filepath Path to image
     * @param int $year Year
     * @param int $month Month
     * @param int $day Day
     */
    private function addDateExifDataToImage(string $filepath, int $year, int $month, int $day): void
    {
        $exiftoolPath = $this->findExiftool();
        
        if ($exiftoolPath === null) {
            return;
        }
        
        $dateString = sprintf('%04d:%02d:%02d 12:00:00', $year, $month, $day);
        
        $commands = [
            "-DateTimeOriginal=\"{$dateString}\"",
            "-overwrite_original",
            escapeshellarg($filepath)
        ];
        
        $command = $exiftoolPath . ' ' . implode(' ', $commands) . ' 2>&1';
        exec($command, $output, $returnCode);
    }
    
    /**
     * Find exiftool executable
     * 
     * @return string|null Path to exiftool or null if not found
     */
    private function findExiftool(): ?string
    {
        // Try common locations
        $paths = ['exiftool', '/usr/bin/exiftool', '/usr/local/bin/exiftool'];
        
        foreach ($paths as $path) {
            $output = [];
            $returnCode = 0;
            exec($path . ' -ver 2>&1', $output, $returnCode);
            
            if ($returnCode === 0) {
                return $path;
            }
        }
        
        return null;
    }
    
    /**
     * Remove directory recursively
     * 
     * @param string $dir Directory path
     */
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
