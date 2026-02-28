<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Upload\UploadHandler;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests for File Size Limit Enforcement
 * 
 * Tests universal properties that should hold true for file size validation.
 */
class FileSizeLimitPropertyTest extends TestCase
{
    use TestTrait;
    
    private string $testFilesDir;
    
    // File size limits (matching UploadHandler constants)
    private const MAX_IMAGE_SIZE = 50 * 1024 * 1024; // 50MB
    private const MAX_VIDEO_SIZE = 100 * 1024 * 1024; // 100MB
    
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
     * Feature: image-gallery-cms, Property 3: File size limit enforcement
     * 
     * For any file exceeding the maximum size limit, attempting to upload should result
     * in rejection with an error message.
     * 
     * Validates: Requirements 9.9
     */
    public function testProperty3_FileSizeLimitEnforcement_Images(): void
    {
        $this->forAll(
            Generator\elements(['image/jpeg', 'image/png', 'image/gif']),
            Generator\choose(self::MAX_IMAGE_SIZE + 1, self::MAX_IMAGE_SIZE + (10 * 1024 * 1024)), // 50MB+1 to 60MB
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $mimeType, int $oversizedFileSize, string $commonName) {
                $handler = new UploadHandler();
                
                // Create an oversized test file
                $testFile = $this->createOversizedTestFile($mimeType, $oversizedFileSize);
                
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
                
                // Property: Oversized file should be rejected
                $this->assertFalse(
                    $result->success,
                    sprintf(
                        'Oversized file (%d bytes) should be rejected for MIME type %s',
                        $oversizedFileSize,
                        $mimeType
                    )
                );
                
                // Property: Rejection should include an error message
                $this->assertNotNull(
                    $result->errorMessage,
                    'Rejection should include an error message'
                );
                
                // Property: Error message should mention file size
                $this->assertStringContainsString(
                    'size',
                    strtolower($result->errorMessage),
                    'Error message should mention file size'
                );
                
                // Property: Error message should mention the limit
                $this->assertStringContainsString(
                    'exceeds',
                    strtolower($result->errorMessage),
                    'Error message should mention that size exceeds limit'
                );
                
                // Property: No media ID should be generated for rejected upload
                $this->assertNull(
                    $result->mediaId,
                    'No media ID should be generated for rejected upload'
                );
                
                // Clean up test file
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }

    
    /**
     * @test
     * Feature: image-gallery-cms, Property 3: File size limit enforcement (videos)
     * 
     * For any video file exceeding the maximum size limit, attempting to upload should
     * result in rejection with an error message.
     * 
     * Validates: Requirements 9.9
     */
    public function testProperty3_FileSizeLimitEnforcement_Videos(): void
    {
        $this->forAll(
            Generator\elements(['video/mp4', 'video/quicktime']),
            Generator\choose(self::MAX_VIDEO_SIZE + 1, self::MAX_VIDEO_SIZE + (10 * 1024 * 1024)), // 100MB+1 to 110MB
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $mimeType, int $oversizedFileSize, string $commonName) {
                $handler = new UploadHandler();
                
                // Create an oversized test file
                $testFile = $this->createOversizedTestFile($mimeType, $oversizedFileSize);
                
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
                
                // Property: Oversized video should be rejected
                $this->assertFalse(
                    $result->success,
                    sprintf(
                        'Oversized video (%d bytes) should be rejected for MIME type %s',
                        $oversizedFileSize,
                        $mimeType
                    )
                );
                
                // Property: Rejection should include an error message
                $this->assertNotNull(
                    $result->errorMessage,
                    'Rejection should include an error message'
                );
                
                // Property: Error message should mention file size
                $this->assertStringContainsString(
                    'size',
                    strtolower($result->errorMessage),
                    'Error message should mention file size'
                );
                
                // Property: No media ID should be generated for rejected upload
                $this->assertNull(
                    $result->mediaId,
                    'No media ID should be generated for rejected upload'
                );
                
                // Clean up test file
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 3: File size limit enforcement (boundary testing)
     * 
     * For any file at exactly the maximum size limit, upload should succeed.
     * For any file at exactly one byte over the limit, upload should fail.
     * 
     * Validates: Requirements 9.9
     */
    public function testProperty3_FileSizeLimitEnforcement_BoundaryConditions(): void
    {
        $this->forAll(
            Generator\elements([
                ['mime' => 'image/jpeg', 'limit' => self::MAX_IMAGE_SIZE],
                ['mime' => 'image/png', 'limit' => self::MAX_IMAGE_SIZE],
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (array $fileType, string $commonName) {
                $handler = new UploadHandler();
                
                // Test 1: File at exactly the limit should succeed
                $testFileAtLimit = $this->createTestFileWithExactSize(
                    $fileType['mime'],
                    $fileType['limit']
                );
                
                $uploadedFileAtLimit = [
                    'name' => $testFileAtLimit['filename'],
                    'type' => $fileType['mime'],
                    'tmp_name' => $testFileAtLimit['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFileAtLimit['size'],
                ];
                
                $resultAtLimit = $handler->handleUpload($uploadedFileAtLimit, $commonName);
                
                // Property: File at exactly the limit should be accepted
                $this->assertTrue(
                    $resultAtLimit->success,
                    sprintf(
                        'File at exactly the limit (%d bytes) should be accepted',
                        $fileType['limit']
                    )
                );
                
                // Test 2: File at one byte over the limit should fail
                $testFileOverLimit = $this->createTestFileWithExactSize(
                    $fileType['mime'],
                    $fileType['limit'] + 1
                );
                
                $uploadedFileOverLimit = [
                    'name' => $testFileOverLimit['filename'],
                    'type' => $fileType['mime'],
                    'tmp_name' => $testFileOverLimit['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFileOverLimit['size'],
                ];
                
                $resultOverLimit = $handler->handleUpload($uploadedFileOverLimit, $commonName);
                
                // Property: File at one byte over the limit should be rejected
                $this->assertFalse(
                    $resultOverLimit->success,
                    sprintf(
                        'File at one byte over the limit (%d bytes) should be rejected',
                        $fileType['limit'] + 1
                    )
                );
                
                // Clean up test files
                if (file_exists($testFileAtLimit['path'])) {
                    unlink($testFileAtLimit['path']);
                }
                if (file_exists($testFileOverLimit['path'])) {
                    unlink($testFileOverLimit['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 3: File size limit enforcement (various sizes)
     * 
     * For any file size significantly exceeding the limit, upload should be rejected.
     * 
     * Validates: Requirements 9.9
     */
    public function testProperty3_FileSizeLimitEnforcement_VariousOversizes(): void
    {
        $this->forAll(
            Generator\elements(['image/jpeg', 'image/png']),
            Generator\elements([
                self::MAX_IMAGE_SIZE + 1024,           // Just over limit
                self::MAX_IMAGE_SIZE + (1024 * 1024),  // 1MB over
                self::MAX_IMAGE_SIZE + (5 * 1024 * 1024), // 5MB over
                self::MAX_IMAGE_SIZE + (10 * 1024 * 1024), // 10MB over
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $mimeType, int $oversizedFileSize, string $commonName) {
                $handler = new UploadHandler();
                
                // Create an oversized test file
                $testFile = $this->createOversizedTestFile($mimeType, $oversizedFileSize);
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => $mimeType,
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: All oversized files should be rejected
                $this->assertFalse(
                    $result->success,
                    sprintf(
                        'Oversized file (%d bytes) should be rejected',
                        $oversizedFileSize
                    )
                );
                
                // Property: Error message should be descriptive
                $this->assertNotNull($result->errorMessage);
                $this->assertStringContainsString('exceeds', strtolower($result->errorMessage));
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * Create an oversized test file
     * 
     * @param string $mimeType The MIME type
     * @param int $targetSize Target file size in bytes
     * @return array File information
     */
    private function createOversizedTestFile(string $mimeType, int $targetSize): array
    {
        $extension = $this->getExtensionForMimeType($mimeType);
        $filename = 'test_oversized_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create a file with the target size by writing random data
        $handle = fopen($filepath, 'wb');
        
        // Write in chunks to avoid memory issues
        $chunkSize = 1024 * 1024; // 1MB chunks
        $written = 0;
        
        while ($written < $targetSize) {
            $remaining = $targetSize - $written;
            $writeSize = min($chunkSize, $remaining);
            fwrite($handle, random_bytes($writeSize));
            $written += $writeSize;
        }
        
        fclose($handle);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Create a test file with exact size
     * 
     * @param string $mimeType The MIME type
     * @param int $exactSize Exact file size in bytes
     * @return array File information
     */
    private function createTestFileWithExactSize(string $mimeType, int $exactSize): array
    {
        $extension = $this->getExtensionForMimeType($mimeType);
        $filename = 'test_exact_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create a file with exact size
        $handle = fopen($filepath, 'wb');
        fwrite($handle, random_bytes($exactSize));
        fclose($handle);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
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
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/x-msvideo' => 'avi',
            'video/webm' => 'webm',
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
