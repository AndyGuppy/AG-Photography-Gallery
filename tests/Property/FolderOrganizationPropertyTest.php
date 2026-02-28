<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Storage\ImageStorage;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests for Folder Organization
 * 
 * Tests universal properties for organizing files in folders by common name.
 */
class FolderOrganizationPropertyTest extends TestCase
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
     * Feature: image-gallery-cms, Property 19: Folder organization
     * 
     * For any uploaded image, the Image_Storage should create or reuse a folder
     * named after the sanitized common name and store the image within it.
     * 
     * Validates: Requirements 4.1, 4.2
     */
    public function testProperty19_FolderOrganization_CreateFolder(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create test file
                $testFile = $this->createTestFile();
                
                // Store media
                $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
                
                // Property: File should be stored successfully
                $this->assertFileExists(
                    $storedPath,
                    'File should be stored successfully'
                );
                
                // Property: File should be in a subfolder
                $relativePath = str_replace($this->testStorageDir . '/', '', $storedPath);
                $pathParts = explode('/', str_replace('\\', '/', $relativePath));
                
                $this->assertGreaterThan(
                    1,
                    count($pathParts),
                    'File should be in a subfolder, not root'
                );
                
                // Property: Folder should exist
                $folderPath = dirname($storedPath);
                $this->assertDirectoryExists(
                    $folderPath,
                    'Folder should be created'
                );
                
                // Property: Folder should be readable and writable
                $this->assertTrue(
                    is_readable($folderPath),
                    'Folder should be readable'
                );
                
                $this->assertTrue(
                    is_writable($folderPath),
                    'Folder should be writable'
                );
                
                // Clean up
                unlink($testFile);
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 19: Folder organization (reuse existing folder)
     * 
     * For any images with the same common name, they should be stored in the same folder.
     * 
     * Validates: Requirements 4.1, 4.2
     */
    public function testProperty19_FolderOrganization_ReuseFolder(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            }),
            Generator\choose(2, 5)
        )
            ->then(function (string $commonName, int $fileCount) {
                $storage = new ImageStorage($this->testStorageDir);
                
                $storedPaths = [];
                
                // Store multiple files with same common name
                for ($i = 0; $i < $fileCount; $i++) {
                    $testFile = $this->createTestFile();
                    $filename = $storage->generateUniqueFilename('jpg');
                    $storedPath = $storage->storeMedia($testFile, $commonName, $filename);
                    
                    $storedPaths[] = $storedPath;
                    unlink($testFile);
                    usleep(1000);
                }
                
                // Property: All files should exist
                foreach ($storedPaths as $path) {
                    $this->assertFileExists($path);
                }
                
                // Property: All files should be in the same folder
                $folders = array_map('dirname', $storedPaths);
                $uniqueFolders = array_unique($folders);
                
                $this->assertCount(
                    1,
                    $uniqueFolders,
                    'All files with same common name should be in the same folder'
                );
                
                // Property: Folder should contain all files
                $folderPath = $folders[0];
                $filesInFolder = glob($folderPath . '/*');
                
                $this->assertCount(
                    $fileCount,
                    $filesInFolder,
                    'Folder should contain all stored files'
                );
            });
    }

    
    /**
     * @test
     * Feature: image-gallery-cms, Property 19: Folder organization (different common names)
     * 
     * For any images with different common names, they should be stored in different folders.
     * 
     * Validates: Requirements 4.1, 4.2
     */
    public function testProperty19_FolderOrganization_DifferentFolders(): void
    {
        $this->forAll(
            Generator\tuple(
                Generator\string()->suchThat(function ($str) {
                    return !empty(trim($str));
                }),
                Generator\string()->suchThat(function ($str) {
                    return !empty(trim($str));
                })
            )->suchThat(function ($tuple) {
                // Ensure common names are different after sanitization
                return strtolower(trim($tuple[0])) !== strtolower(trim($tuple[1]));
            })
        )
            ->then(function (array $commonNames) {
                $storage = new ImageStorage($this->testStorageDir);
                
                $storedPaths = [];
                
                // Store files with different common names
                foreach ($commonNames as $commonName) {
                    $testFile = $this->createTestFile();
                    $filename = $storage->generateUniqueFilename('jpg');
                    $storedPath = $storage->storeMedia($testFile, $commonName, $filename);
                    
                    $storedPaths[] = $storedPath;
                    unlink($testFile);
                }
                
                // Property: All files should exist
                foreach ($storedPaths as $path) {
                    $this->assertFileExists($path);
                }
                
                // Property: Files should be in different folders
                $folders = array_map('dirname', $storedPaths);
                $uniqueFolders = array_unique($folders);
                
                $this->assertCount(
                    count($commonNames),
                    $uniqueFolders,
                    'Files with different common names should be in different folders'
                );
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 19: Folder organization (folder structure)
     * 
     * For any uploaded image, the folder structure should follow the pattern:
     * base_path/sanitized-common-name/filename
     * 
     * Validates: Requirements 4.1, 4.2
     */
    public function testProperty19_FolderOrganization_FolderStructure(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create test file
                $testFile = $this->createTestFile();
                $filename = 'test.jpg';
                
                // Store media
                $storedPath = $storage->storeMedia($testFile, $commonName, $filename);
                
                // Property: Path should start with base path
                $this->assertStringStartsWith(
                    $this->testStorageDir,
                    $storedPath,
                    'Stored path should start with base path'
                );
                
                // Property: Path should contain sanitized folder name
                $relativePath = str_replace($this->testStorageDir . '/', '', $storedPath);
                $pathParts = explode('/', str_replace('\\', '/', $relativePath));
                
                $this->assertCount(
                    2,
                    $pathParts,
                    'Path should have exactly 2 parts: folder and filename'
                );
                
                // Property: Folder name should be sanitized
                $folderName = $pathParts[0];
                $this->assertMatchesRegularExpression(
                    '/^[a-z0-9\-_]+$/',
                    $folderName,
                    'Folder name should be sanitized'
                );
                
                // Property: Filename should match
                $this->assertEquals(
                    $filename,
                    $pathParts[1],
                    'Filename should match the provided filename'
                );
                
                // Clean up
                unlink($testFile);
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 19: Folder organization (folder permissions)
     * 
     * For any created folder, it should have proper permissions (755).
     * 
     * Validates: Requirements 4.1, 4.2
     */
    public function testProperty19_FolderOrganization_FolderPermissions(): void
    {
        $this->forAll(
            Generator\string()->suchThat(function ($str) {
                return !empty(trim($str));
            })
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create test file
                $testFile = $this->createTestFile();
                
                // Store media
                $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
                
                // Get folder path
                $folderPath = dirname($storedPath);
                
                // Property: Folder should exist
                $this->assertDirectoryExists($folderPath);
                
                // Property: Folder should be readable
                $this->assertTrue(
                    is_readable($folderPath),
                    'Folder should be readable'
                );
                
                // Property: Folder should be writable
                $this->assertTrue(
                    is_writable($folderPath),
                    'Folder should be writable'
                );
                
                // Property: Folder should be executable (can list contents)
                $this->assertTrue(
                    is_executable($folderPath),
                    'Folder should be executable'
                );
                
                // Clean up
                unlink($testFile);
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 19: Folder organization (nested structure prevention)
     * 
     * For any common name, folders should not be nested beyond one level.
     * 
     * Validates: Requirements 4.1, 4.2
     */
    public function testProperty19_FolderOrganization_NoNestedFolders(): void
    {
        $this->forAll(
            Generator\elements([
                'Simple Name',
                'Name/With/Slashes',
                'Name\\With\\Backslashes',
                '../Parent/Directory',
                '../../Grandparent',
            ])
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create test file
                $testFile = $this->createTestFile();
                
                // Store media
                $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
                
                // Property: Path should only have one level of folders
                $relativePath = str_replace($this->testStorageDir . '/', '', $storedPath);
                $pathParts = explode('/', str_replace('\\', '/', $relativePath));
                
                $this->assertCount(
                    2,
                    $pathParts,
                    'Path should have exactly 2 parts: one folder level and filename'
                );
                
                // Property: File should be within base path (no directory traversal)
                $realBasePath = realpath($this->testStorageDir);
                $realStoredPath = realpath($storedPath);
                
                $this->assertStringStartsWith(
                    $realBasePath,
                    $realStoredPath,
                    'Stored file should be within base path (no directory traversal)'
                );
                
                // Clean up
                unlink($testFile);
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
