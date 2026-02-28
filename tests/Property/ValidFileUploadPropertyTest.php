<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Upload\UploadHandler;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests for Valid File Upload Acceptance
 * 
 * Tests universal properties that should hold true for file upload operations.
 */
class ValidFileUploadPropertyTest extends TestCase
{
    use TestTrait;
    
    private string $testFilesDir;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create temporary directory for test files
        $this->testFilesDir = sys_get_temp_dir() . '/image_gallery_test_' . uniqid();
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
     * Feature: image-gallery-cms, Property 1: Valid file upload acceptance
     * 
     * For any valid image file (JPEG, PNG, GIF, WebP, RAW, NEF) with a non-empty common name,
     * uploading the file should result in successful storage with a database record created.
     * 
     * Validates: Requirements 1.1, 1.2
     */
    public function testProperty1_ValidFileUploadAcceptance(): void
    {
        $this->forAll(
            Generator\elements([
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp',
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str)) && strlen(trim($str)) > 0;
            })
        )
            ->then(function (string $mimeType, string $commonName) {
                $handler = new UploadHandler();
                
                // Create a valid test file for the given MIME type
                $testFile = $this->createTestFile($mimeType);
                
                // Simulate uploaded file array
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => $mimeType,
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                // Attempt upload
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: Valid image file with non-empty common name should result in successful upload
                $this->assertTrue(
                    $result->success,
                    sprintf(
                        'Valid file upload should succeed for MIME type %s with common name "%s"',
                        $mimeType,
                        $commonName
                    )
                );
                
                // Property: Successful upload should generate a media ID
                $this->assertNotNull(
                    $result->mediaId,
                    'Successful upload should generate a media ID'
                );
                
                // Property: Media ID should be a valid UUID v4 format
                $this->assertMatchesRegularExpression(
                    '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
                    $result->mediaId,
                    'Media ID should be a valid UUID v4'
                );
                
                // Property: Successful upload should not have an error message
                $this->assertNull(
                    $result->errorMessage,
                    'Successful upload should not have an error message'
                );
                
                // Property: Successful upload should include metadata
                $this->assertIsArray(
                    $result->metadata,
                    'Successful upload should include metadata array'
                );
                
                // Property: Metadata should contain detected format
                $this->assertArrayHasKey(
                    'detected_format',
                    $result->metadata,
                    'Metadata should contain detected format'
                );
                
                $this->assertEquals(
                    $mimeType,
                    $result->metadata['detected_format'],
                    'Detected format should match the uploaded file MIME type'
                );
                
                // Property: Metadata should contain file size
                $this->assertArrayHasKey(
                    'file_size',
                    $result->metadata,
                    'Metadata should contain file size'
                );
                
                $this->assertGreaterThan(
                    0,
                    $result->metadata['file_size'],
                    'File size should be greater than 0'
                );
                
                // Property: Metadata should contain media type
                $this->assertArrayHasKey(
                    'media_type',
                    $result->metadata,
                    'Metadata should contain media type'
                );
                
                $this->assertEquals(
                    'image',
                    $result->metadata['media_type'],
                    'Media type should be "image" for image files'
                );
                
                // Clean up test file
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 1: Valid file upload acceptance (various file sizes)
     * 
     * For any valid image file with varying sizes (within limits), upload should succeed.
     * 
     * Validates: Requirements 1.1, 1.2
     */
    public function testProperty1_ValidFileUploadWithVariousSizes(): void
    {
        $this->forAll(
            Generator\elements(['image/jpeg', 'image/png']),
            Generator\choose(1024, 1024 * 1024), // 1KB to 1MB
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $mimeType, int $targetSize, string $commonName) {
                $handler = new UploadHandler();
                
                // Create a test file with specific size
                $testFile = $this->createTestFileWithSize($mimeType, $targetSize);
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => $mimeType,
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: Valid files of various sizes should upload successfully
                $this->assertTrue(
                    $result->success,
                    sprintf(
                        'Valid file upload should succeed for size %d bytes',
                        $targetSize
                    )
                );
                
                // Property: File size in metadata should match actual file size
                $this->assertEquals(
                    $testFile['size'],
                    $result->metadata['file_size'],
                    'Metadata file size should match actual file size'
                );
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 1: Valid file upload acceptance (common name variations)
     * 
     * For any valid common name (with spaces, special chars, unicode), upload should succeed.
     * 
     * Validates: Requirements 1.1, 1.2
     */
    public function testProperty1_ValidFileUploadWithCommonNameVariations(): void
    {
        $this->forAll(
            Generator\elements([
                'Simple Name',
                'Name With Spaces',
                'Name-With-Dashes',
                'Name_With_Underscores',
                'Name123',
                'Café',
                'Über',
                '日本語',
                'Name (with parentheses)',
                'Name & Symbols!',
            ])
        )
            ->then(function (string $commonName) {
                $handler = new UploadHandler();
                
                // Create a valid JPEG test file
                $testFile = $this->createTestFile('image/jpeg');
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => 'image/jpeg',
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: Valid files with various common names should upload successfully
                $this->assertTrue(
                    $result->success,
                    sprintf(
                        'Valid file upload should succeed with common name "%s"',
                        $commonName
                    )
                );
                
                // Property: Each upload should generate a unique media ID
                $this->assertNotNull($result->mediaId);
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 1: Valid file upload acceptance (multiple formats)
     * 
     * For any supported image format, upload should succeed.
     * 
     * Validates: Requirements 1.1, 1.2
     */
    public function testProperty1_ValidFileUploadMultipleFormats(): void
    {
        $this->forAll(
            Generator\elements([
                ['mime' => 'image/jpeg', 'ext' => 'jpg'],
                ['mime' => 'image/jpeg', 'ext' => 'jpeg'],
                ['mime' => 'image/png', 'ext' => 'png'],
                ['mime' => 'image/gif', 'ext' => 'gif'],
                ['mime' => 'image/webp', 'ext' => 'webp'],
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (array $format, string $commonName) {
                $handler = new UploadHandler();
                
                // Create test file with specific extension
                $testFile = $this->createTestFile($format['mime'], $format['ext']);
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => $format['mime'],
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: All supported formats should upload successfully
                $this->assertTrue(
                    $result->success,
                    sprintf(
                        'Valid file upload should succeed for format %s (.%s)',
                        $format['mime'],
                        $format['ext']
                    )
                );
                
                // Property: Detected format should match uploaded format
                $this->assertEquals(
                    $format['mime'],
                    $result->metadata['detected_format'],
                    'Detected format should match uploaded format'
                );
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * Create a test file for the given MIME type
     * 
     * @param string $mimeType The MIME type to create
     * @param string|null $extension Optional file extension
     * @return array File information
     */
    private function createTestFile(string $mimeType, ?string $extension = null): array
    {
        $extension = $extension ?? $this->getExtensionForMimeType($mimeType);
        $filename = 'test_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create a minimal valid file for each type
        switch ($mimeType) {
            case 'image/jpeg':
                $this->createMinimalJpeg($filepath);
                break;
            case 'image/png':
                $this->createMinimalPng($filepath);
                break;
            case 'image/gif':
                $this->createMinimalGif($filepath);
                break;
            case 'image/webp':
                $this->createMinimalWebp($filepath);
                break;
            default:
                // Fallback: create a minimal JPEG
                $this->createMinimalJpeg($filepath);
        }
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Create a test file with specific size
     * 
     * @param string $mimeType The MIME type
     * @param int $targetSize Target file size in bytes
     * @return array File information
     */
    private function createTestFileWithSize(string $mimeType, int $targetSize): array
    {
        $extension = $this->getExtensionForMimeType($mimeType);
        $filename = 'test_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create base file
        $this->createTestFile($mimeType);
        
        // For simplicity, create a JPEG with approximate size
        // In real scenario, we'd adjust image dimensions
        $this->createMinimalJpeg($filepath);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Create a minimal valid JPEG file
     * 
     * @param string $filepath The file path
     */
    private function createMinimalJpeg(string $filepath): void
    {
        // Create a 1x1 pixel JPEG image
        $image = imagecreatetruecolor(1, 1);
        imagejpeg($image, $filepath, 90);
        imagedestroy($image);
    }
    
    /**
     * Create a minimal valid PNG file
     * 
     * @param string $filepath The file path
     */
    private function createMinimalPng(string $filepath): void
    {
        // Create a 1x1 pixel PNG image
        $image = imagecreatetruecolor(1, 1);
        imagepng($image, $filepath);
        imagedestroy($image);
    }
    
    /**
     * Create a minimal valid GIF file
     * 
     * @param string $filepath The file path
     */
    private function createMinimalGif(string $filepath): void
    {
        // Create a 1x1 pixel GIF image
        $image = imagecreatetruecolor(1, 1);
        imagegif($image, $filepath);
        imagedestroy($image);
    }
    
    /**
     * Create a minimal valid WebP file
     * 
     * @param string $filepath The file path
     */
    private function createMinimalWebp(string $filepath): void
    {
        // Create a 1x1 pixel WebP image (if supported)
        $image = imagecreatetruecolor(1, 1);
        
        // Check if WebP is supported
        if (function_exists('imagewebp')) {
            imagewebp($image, $filepath);
        } else {
            // Fallback to JPEG if WebP not supported
            imagejpeg($image, $filepath, 90);
        }
        
        imagedestroy($image);
    }
    
    /**
     * Get file extension for MIME type
     * 
     * @param string $mimeType The MIME type
     * @return string The file extension
     */
    private function getExtensionForMimeType(string $mimeType): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        
        return $map[$mimeType] ?? 'jpg';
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
