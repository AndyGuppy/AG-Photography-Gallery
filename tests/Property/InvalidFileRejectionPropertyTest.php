<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Upload\UploadHandler;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests for Invalid File Rejection
 * 
 * Tests that invalid files are properly rejected with descriptive error messages.
 */
class InvalidFileRejectionPropertyTest extends TestCase
{
    use TestTrait;
    
    private string $testFilesDir;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create temporary directory for test files
        $this->testFilesDir = sys_get_temp_dir() . '/image_gallery_test_invalid_' . uniqid();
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
     * Feature: image-gallery-cms, Property 2: Invalid file rejection
     * 
     * For any invalid file (unsupported format, corrupted, or mismatched extension),
     * attempting to upload should result in rejection with a descriptive error message.
     * 
     * Validates: Requirements 1.3, 9.6, 9.7, 9.8
     */
    public function testProperty2_UnsupportedFormatRejection(): void
    {
        $this->forAll(
            Generator\elements([
                ['mime' => 'text/plain', 'ext' => 'txt', 'content' => 'This is a text file'],
                ['mime' => 'application/pdf', 'ext' => 'pdf', 'content' => '%PDF-1.4'],
                ['mime' => 'application/zip', 'ext' => 'zip', 'content' => 'PK'],
                ['mime' => 'text/html', 'ext' => 'html', 'content' => '<html></html>'],
                ['mime' => 'application/json', 'ext' => 'json', 'content' => '{}'],
                ['mime' => 'text/csv', 'ext' => 'csv', 'content' => 'a,b,c'],
                ['mime' => 'application/xml', 'ext' => 'xml', 'content' => '<?xml version="1.0"?>'],
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (array $fileInfo, string $commonName) {
                $handler = new UploadHandler();
                
                // Create an invalid file
                $testFile = $this->createInvalidFile($fileInfo['mime'], $fileInfo['ext'], $fileInfo['content']);
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => $fileInfo['mime'],
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: Invalid file should be rejected
                $this->assertFalse(
                    $result->success,
                    sprintf(
                        'Invalid file with MIME type %s should be rejected',
                        $fileInfo['mime']
                    )
                );
                
                // Property: Rejection should include descriptive error message
                $this->assertNotNull(
                    $result->errorMessage,
                    'Rejection should include an error message'
                );
                
                $this->assertNotEmpty(
                    $result->errorMessage,
                    'Error message should not be empty'
                );
                
                // Property: Error message should mention unsupported format
                $this->assertStringContainsStringIgnoringCase(
                    'unsupported',
                    $result->errorMessage,
                    'Error message should indicate unsupported format'
                );
                
                // Property: No media ID should be generated for rejected files
                $this->assertNull(
                    $result->mediaId,
                    'No media ID should be generated for rejected files'
                );
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 2: Invalid file rejection (mismatched extension)
     * 
     * For any file where the extension does not match the actual file format,
     * the upload should be rejected.
     * 
     * Validates: Requirements 9.7, 9.8
     */
    public function testProperty2_MismatchedExtensionRejection(): void
    {
        $this->forAll(
            Generator\elements([
                // JPEG content with wrong extension
                ['actual_mime' => 'image/jpeg', 'fake_ext' => 'png'],
                ['actual_mime' => 'image/jpeg', 'fake_ext' => 'gif'],
                ['actual_mime' => 'image/jpeg', 'fake_ext' => 'webp'],
                // PNG content with wrong extension
                ['actual_mime' => 'image/png', 'fake_ext' => 'jpg'],
                ['actual_mime' => 'image/png', 'fake_ext' => 'gif'],
                // GIF content with wrong extension
                ['actual_mime' => 'image/gif', 'fake_ext' => 'jpg'],
                ['actual_mime' => 'image/gif', 'fake_ext' => 'png'],
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (array $mismatch, string $commonName) {
                $handler = new UploadHandler();
                
                // Create a file with mismatched extension
                $testFile = $this->createFileWithMismatchedExtension(
                    $mismatch['actual_mime'],
                    $mismatch['fake_ext']
                );
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => $mismatch['actual_mime'],
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: File with mismatched extension should be rejected
                $this->assertFalse(
                    $result->success,
                    sprintf(
                        'File with MIME type %s and extension .%s should be rejected',
                        $mismatch['actual_mime'],
                        $mismatch['fake_ext']
                    )
                );
                
                // Property: Error message should mention extension mismatch
                $this->assertNotNull($result->errorMessage);
                $this->assertStringContainsStringIgnoringCase(
                    'extension',
                    $result->errorMessage,
                    'Error message should mention extension issue'
                );
                
                // Property: Error message should mention the mismatched extension
                $this->assertStringContainsString(
                    $mismatch['fake_ext'],
                    $result->errorMessage,
                    'Error message should mention the incorrect extension'
                );
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 2: Invalid file rejection (corrupted files)
     * 
     * For any corrupted file that cannot be properly validated,
     * the upload should be rejected.
     * 
     * Validates: Requirements 1.3, 9.6
     */
    public function testProperty2_CorruptedFileRejection(): void
    {
        $this->forAll(
            Generator\elements([
                ['ext' => 'jpg', 'content' => 'CORRUPTED_JPEG_DATA'],
                ['ext' => 'png', 'content' => 'CORRUPTED_PNG_DATA'],
                ['ext' => 'gif', 'content' => 'CORRUPTED_GIF_DATA'],
                ['ext' => 'webp', 'content' => 'CORRUPTED_WEBP_DATA'],
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (array $fileInfo, string $commonName) {
                $handler = new UploadHandler();
                
                // Create a corrupted file
                $testFile = $this->createCorruptedFile($fileInfo['ext'], $fileInfo['content']);
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => 'image/' . ($fileInfo['ext'] === 'jpg' ? 'jpeg' : $fileInfo['ext']),
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: Corrupted file should be rejected
                $this->assertFalse(
                    $result->success,
                    sprintf(
                        'Corrupted file with extension .%s should be rejected',
                        $fileInfo['ext']
                    )
                );
                
                // Property: Rejection should include error message
                $this->assertNotNull(
                    $result->errorMessage,
                    'Corrupted file rejection should include error message'
                );
                
                // Property: No media ID for corrupted files
                $this->assertNull(
                    $result->mediaId,
                    'No media ID should be generated for corrupted files'
                );
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 2: Invalid file rejection (executable files disguised as images)
     * 
     * For any executable or script file with an image extension,
     * the upload should be rejected based on actual file content.
     * 
     * Validates: Requirements 9.7, 9.8
     */
    public function testProperty2_ExecutableFileRejection(): void
    {
        $this->forAll(
            Generator\elements([
                ['ext' => 'jpg', 'content' => '#!/bin/bash\necho "malicious"'],
                ['ext' => 'png', 'content' => '<?php system($_GET["cmd"]); ?>'],
                ['ext' => 'gif', 'content' => '<script>alert("xss")</script>'],
                ['ext' => 'webp', 'content' => 'MZ\x90\x00'], // PE executable header
            ]),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (array $fileInfo, string $commonName) {
                $handler = new UploadHandler();
                
                // Create a malicious file disguised as image
                $testFile = $this->createMaliciousFile($fileInfo['ext'], $fileInfo['content']);
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => 'image/' . ($fileInfo['ext'] === 'jpg' ? 'jpeg' : $fileInfo['ext']),
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => $testFile['size'],
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: Executable file disguised as image should be rejected
                $this->assertFalse(
                    $result->success,
                    sprintf(
                        'Executable file with extension .%s should be rejected',
                        $fileInfo['ext']
                    )
                );
                
                // Property: Error message should be descriptive
                $this->assertNotNull($result->errorMessage);
                $this->assertNotEmpty($result->errorMessage);
                
                // Property: No media ID for malicious files
                $this->assertNull($result->mediaId);
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 2: Invalid file rejection (empty files)
     * 
     * For any empty file, the upload should be rejected.
     * 
     * Validates: Requirements 1.3, 9.6
     */
    public function testProperty2_EmptyFileRejection(): void
    {
        $this->forAll(
            Generator\elements(['jpg', 'png', 'gif', 'webp']),
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $extension, string $commonName) {
                $handler = new UploadHandler();
                
                // Create an empty file
                $testFile = $this->createEmptyFile($extension);
                
                $uploadedFile = [
                    'name' => $testFile['filename'],
                    'type' => 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension),
                    'tmp_name' => $testFile['path'],
                    'error' => UPLOAD_ERR_OK,
                    'size' => 0,
                ];
                
                $result = $handler->handleUpload($uploadedFile, $commonName);
                
                // Property: Empty file should be rejected
                $this->assertFalse(
                    $result->success,
                    'Empty file should be rejected'
                );
                
                // Property: Error message should be provided
                $this->assertNotNull($result->errorMessage);
                
                // Property: No media ID for empty files
                $this->assertNull($result->mediaId);
                
                // Clean up
                if (file_exists($testFile['path'])) {
                    unlink($testFile['path']);
                }
            });
    }
    
    /**
     * Create an invalid file with specific MIME type and content
     * 
     * @param string $mimeType The MIME type
     * @param string $extension The file extension
     * @param string $content The file content
     * @return array File information
     */
    private function createInvalidFile(string $mimeType, string $extension, string $content): array
    {
        $filename = 'invalid_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        file_put_contents($filepath, $content);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Create a file with mismatched extension
     * 
     * @param string $actualMimeType The actual MIME type
     * @param string $fakeExtension The fake extension
     * @return array File information
     */
    private function createFileWithMismatchedExtension(string $actualMimeType, string $fakeExtension): array
    {
        $filename = 'mismatched_' . uniqid() . '.' . $fakeExtension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        // Create actual valid image content
        switch ($actualMimeType) {
            case 'image/jpeg':
                $image = imagecreatetruecolor(1, 1);
                imagejpeg($image, $filepath, 90);
                imagedestroy($image);
                break;
            case 'image/png':
                $image = imagecreatetruecolor(1, 1);
                imagepng($image, $filepath);
                imagedestroy($image);
                break;
            case 'image/gif':
                $image = imagecreatetruecolor(1, 1);
                imagegif($image, $filepath);
                imagedestroy($image);
                break;
            default:
                file_put_contents($filepath, 'INVALID');
        }
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Create a corrupted file
     * 
     * @param string $extension The file extension
     * @param string $content The corrupted content
     * @return array File information
     */
    private function createCorruptedFile(string $extension, string $content): array
    {
        $filename = 'corrupted_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        file_put_contents($filepath, $content);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Create a malicious file disguised as an image
     * 
     * @param string $extension The file extension
     * @param string $content The malicious content
     * @return array File information
     */
    private function createMaliciousFile(string $extension, string $content): array
    {
        $filename = 'malicious_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        file_put_contents($filepath, $content);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => filesize($filepath),
        ];
    }
    
    /**
     * Create an empty file
     * 
     * @param string $extension The file extension
     * @return array File information
     */
    private function createEmptyFile(string $extension): array
    {
        $filename = 'empty_' . uniqid() . '.' . $extension;
        $filepath = $this->testFilesDir . '/' . $filename;
        
        touch($filepath);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => 0,
        ];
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
