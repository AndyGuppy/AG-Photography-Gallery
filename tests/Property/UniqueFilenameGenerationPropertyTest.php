<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Storage\ImageStorage;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests for Unique Filename Generation
 * 
 * Tests universal properties for generating unique filenames.
 */
class UniqueFilenameGenerationPropertyTest extends TestCase
{
    use TestTrait;
    
    private string $testStorageDir;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create temporary directory for test storage
        $this->testStorageDir = sys_get_temp_dir() . '/image_gallery_storage_test_' . uniqid();
        if (!is_dir($this->testStorageDir)) {
            mkdir($this->testStorageDir, 0777, true);
        }
    }
    
    protected function tearDown(): void
    {
        // Clean up test storage
        if (is_dir($this->testStorageDir)) {
            $this->removeDirectory($this->testStorageDir);
        }
        
        parent::tearDown();
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 5: Unique filename generation
     * 
     * For any set of images with the same common name, all stored filenames
     * should be unique within the folder.
     * 
     * Validates: Requirements 4.4, 4.5
     */
    public function testProperty5_UniqueFilenameGeneration(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            }),
            Generator\choose(2, 10) // Generate 2-10 files
        )
            ->then(function (string $commonName, int $fileCount) {
                $storage = new ImageStorage($this->testStorageDir);
                
                $storedPaths = [];
                $filenames = [];
                
                // Store multiple files with the same common name
                for ($i = 0; $i < $fileCount; $i++) {
                    $testFile = $this->createTestFile();
                    $filename = $storage->generateUniqueFilename('jpg');
                    $storedPath = $storage->storeMedia($testFile, $commonName, $filename);
                    
                    $storedPaths[] = $storedPath;
                    $filenames[] = basename($storedPath);
                    
                    unlink($testFile);
                    
                    // Small delay to ensure timestamp uniqueness
                    usleep(1000);
                }
                
                // Property: All filenames should be unique
                $uniqueFilenames = array_unique($filenames);
                $this->assertCount(
                    $fileCount,
                    $uniqueFilenames,
                    'All generated filenames should be unique'
                );
                
                // Property: All files should exist
                foreach ($storedPaths as $path) {
                    $this->assertFileExists(
                        $path,
                        'All stored files should exist'
                    );
                }
                
                // Property: All files should be in the same folder
                $folders = array_map('dirname', $storedPaths);
                $uniqueFolders = array_unique($folders);
                $this->assertCount(
                    1,
                    $uniqueFolders,
                    'All files with same common name should be in the same folder'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 5: Unique filename format
     * 
     * For any generated filename, it should follow the UUID + timestamp format.
     * 
     * Validates: Requirements 4.4, 4.5
     */
    public function testProperty5_UniqueFilenameFormat(): void
    {
        $this->forAll(
            Generator\elements(['jpg', 'png', 'gif', 'webp'])
        )
            ->then(function (string $extension) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Generate filename
                $filename = $storage->generateUniqueFilename($extension);
                
                // Property: Filename should have correct extension
                $this->assertStringEndsWith(
                    '.' . $extension,
                    $filename,
                    'Filename should have correct extension'
                );
                
                // Property: Filename should contain UUID pattern
                // UUID v4 format: xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx
                $this->assertMatchesRegularExpression(
                    '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}_\d+\.' . $extension . '$/',
                    $filename,
                    'Filename should follow UUID_timestamp.extension format'
                );
                
                // Property: Filename should contain timestamp
                $parts = explode('_', pathinfo($filename, PATHINFO_FILENAME));
                $this->assertCount(
                    2,
                    $parts,
                    'Filename should contain UUID and timestamp separated by underscore'
                );
                
                $timestamp = (int)$parts[1];
                $this->assertGreaterThan(
                    0,
                    $timestamp,
                    'Timestamp should be a positive integer'
                );
                
                // Property: Timestamp should be recent (within last minute)
                $currentTime = time();
                $this->assertLessThanOrEqual(
                    $currentTime,
                    $timestamp,
                    'Timestamp should not be in the future'
                );
                
                $this->assertGreaterThan(
                    $currentTime - 60,
                    $timestamp,
                    'Timestamp should be recent (within last minute)'
                );
            });
    }

    
    /**
     * @test
     * Feature: image-gallery-cms, Property 5: Unique filename collision resistance
     * 
     * For any rapid sequence of filename generations, all should be unique.
     * 
     * Validates: Requirements 4.4, 4.5
     */
    public function testProperty5_UniqueFilenameCollisionResistance(): void
    {
        $this->forAll(
            Generator\choose(10, 50) // Generate 10-50 filenames rapidly
        )
            ->then(function (int $count) {
                $storage = new ImageStorage($this->testStorageDir);
                
                $filenames = [];
                
                // Generate multiple filenames rapidly
                for ($i = 0; $i < $count; $i++) {
                    $filenames[] = $storage->generateUniqueFilename('jpg');
                }
                
                // Property: All filenames should be unique
                $uniqueFilenames = array_unique($filenames);
                $this->assertCount(
                    $count,
                    $uniqueFilenames,
                    'All rapidly generated filenames should be unique'
                );
                
                // Property: Each filename should be valid
                foreach ($filenames as $filename) {
                    $this->assertMatchesRegularExpression(
                        '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}_\d+\.jpg$/',
                        $filename,
                        'Each filename should be valid'
                    );
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 5: Unique filename with various extensions
     * 
     * For any file extension, unique filenames should be generated correctly.
     * 
     * Validates: Requirements 4.4, 4.5
     */
    public function testProperty5_UniqueFilenameVariousExtensions(): void
    {
        $this->forAll(
            Generator\elements([
                'jpg', 'jpeg', 'png', 'gif', 'webp',
                'nef', 'cr2', 'arw', 'dng', 'raf', 'orf',
                'mp4', 'mov', 'avi', 'webm'
            ])
        )
            ->then(function (string $extension) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Generate multiple filenames with same extension
                $filenames = [];
                for ($i = 0; $i < 5; $i++) {
                    $filenames[] = $storage->generateUniqueFilename($extension);
                    usleep(1000); // Small delay
                }
                
                // Property: All filenames should be unique
                $uniqueFilenames = array_unique($filenames);
                $this->assertCount(
                    5,
                    $uniqueFilenames,
                    'All filenames with same extension should be unique'
                );
                
                // Property: All filenames should have correct extension
                foreach ($filenames as $filename) {
                    $this->assertStringEndsWith(
                        '.' . $extension,
                        $filename,
                        'Filename should have correct extension'
                    );
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 5: Unique filename prevents overwrites
     * 
     * For any set of files stored with same common name, no file should overwrite another.
     * 
     * Validates: Requirements 4.4, 4.5
     */
    public function testProperty5_UniqueFilenamePreventsOverwrites(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            }),
            Generator\choose(3, 5)
        )
            ->then(function (string $commonName, int $fileCount) {
                $storage = new ImageStorage($this->testStorageDir);
                
                $storedPaths = [];
                $fileContents = [];
                
                // Store multiple files with unique content
                for ($i = 0; $i < $fileCount; $i++) {
                    $testFile = $this->createTestFileWithContent($i);
                    $filename = $storage->generateUniqueFilename('jpg');
                    $storedPath = $storage->storeMedia($testFile, $commonName, $filename);
                    
                    $storedPaths[] = $storedPath;
                    $fileContents[$storedPath] = file_get_contents($testFile);
                    
                    unlink($testFile);
                    usleep(1000);
                }
                
                // Property: All files should still exist
                foreach ($storedPaths as $path) {
                    $this->assertFileExists(
                        $path,
                        'All files should exist (no overwrites)'
                    );
                }
                
                // Property: Each file should have its original content
                foreach ($storedPaths as $path) {
                    $this->assertEquals(
                        $fileContents[$path],
                        file_get_contents($path),
                        'Each file should retain its original content (no overwrites)'
                    );
                }
                
                // Property: All files should have different content
                $uniqueContents = array_unique(array_values($fileContents));
                $this->assertCount(
                    $fileCount,
                    $uniqueContents,
                    'All files should have different content'
                );
            });
    }
    
    /**
     * Create a test file
     * 
     * @return string Path to test file
     */
    private function createTestFile(): string
    {
        $filename = sys_get_temp_dir() . '/test_' . uniqid() . '.jpg';
        
        // Create a minimal JPEG
        $image = imagecreatetruecolor(1, 1);
        imagejpeg($image, $filename, 90);
        imagedestroy($image);
        
        return $filename;
    }
    
    /**
     * Create a test file with specific content
     * 
     * @param int $identifier Unique identifier for content
     * @return string Path to test file
     */
    private function createTestFileWithContent(int $identifier): string
    {
        $filename = sys_get_temp_dir() . '/test_' . uniqid() . '.jpg';
        
        // Create a JPEG with unique color based on identifier
        $image = imagecreatetruecolor(10, 10);
        $color = imagecolorallocate($image, $identifier * 10, $identifier * 20, $identifier * 30);
        imagefill($image, 0, 0, $color);
        imagejpeg($image, $filename, 90);
        imagedestroy($image);
        
        return $filename;
    }
    
    /**
     * Remove directory recursively
     * 
     * @param string $dir The directory path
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
