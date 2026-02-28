<?php

namespace ImageGalleryCMS\Tests\Property;

use Eris\Generator;
use Eris\TestTrait;
use ImageGalleryCMS\Storage\ImageStorage;
use PHPUnit\Framework\TestCase;

/**
 * Property-Based Tests for Common Name Sanitization
 * 
 * Tests universal properties for sanitizing common names into valid folder names.
 */
class CommonNameSanitizationPropertyTest extends TestCase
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
     * Feature: image-gallery-cms, Property 4: Common name sanitization
     * 
     * For any common name containing special characters or spaces, the Image_Storage
     * should create a valid folder name by removing special characters and normalizing spaces.
     * 
     * Validates: Requirements 4.3
     */
    public function testProperty4_CommonNameSanitization_SpecialCharacters(): void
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
                'Name (with parentheses)',
                'Name & Symbols!',
                'Name@Email.com',
                'Name#Hash',
                'Name$Dollar',
                'Name%Percent',
                'Name^Caret',
                'Name*Asterisk',
                'Name+Plus',
                'Name=Equals',
                'Name[Brackets]',
                'Name{Braces}',
                'Name|Pipe',
                'Name\\Backslash',
                'Name/Slash',
                'Name:Colon',
                'Name;Semicolon',
                'Name"Quote',
                "Name'Apostrophe",
                'Name<Less>',
                'Name,Comma',
                'Name.Period',
                'Name?Question',
            ])
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create a test file
                $testFile = $this->createTestFile();
                
                // Store media with the common name
                $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
                
                // Property: Stored path should exist
                $this->assertFileExists(
                    $storedPath,
                    'File should be stored successfully'
                );
                
                // Property: Path should contain sanitized folder name
                $pathParts = explode('/', str_replace('\\', '/', $storedPath));
                $folderName = $pathParts[count($pathParts) - 2];
                
                // Property: Folder name should be lowercase
                $this->assertEquals(
                    strtolower($folderName),
                    $folderName,
                    'Folder name should be lowercase'
                );
                
                // Property: Folder name should not contain spaces
                $this->assertStringNotContainsString(
                    ' ',
                    $folderName,
                    'Folder name should not contain spaces'
                );
                
                // Property: Folder name should only contain valid characters (alphanumeric, hyphens, underscores)
                $this->assertMatchesRegularExpression(
                    '/^[a-z0-9\-_]+$/',
                    $folderName,
                    'Folder name should only contain alphanumeric characters, hyphens, and underscores'
                );
                
                // Property: Folder name should not be empty
                $this->assertNotEmpty(
                    $folderName,
                    'Folder name should not be empty'
                );
                
                // Clean up
                unlink($testFile);
            });
    }

    
    /**
     * @test
     * Feature: image-gallery-cms, Property 4: Common name sanitization (spaces to hyphens)
     * 
     * For any common name with spaces, spaces should be replaced with hyphens.
     * 
     * Validates: Requirements 4.3
     */
    public function testProperty4_CommonNameSanitization_SpacesToHyphens(): void
    {
        $this->forAll(
            Generator\elements([
                'One Two Three',
                'Multiple   Spaces',
                'Leading Spaces',
                'Trailing Spaces ',
                ' Both Sides ',
                'Tab	Separated',
            ])
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create a test file
                $testFile = $this->createTestFile();
                
                // Store media
                $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
                
                // Extract folder name
                $pathParts = explode('/', str_replace('\\', '/', $storedPath));
                $folderName = $pathParts[count($pathParts) - 2];
                
                // Property: Spaces should be replaced with hyphens
                $this->assertStringNotContainsString(
                    ' ',
                    $folderName,
                    'Spaces should be replaced with hyphens'
                );
                
                // Property: Should contain hyphens (unless all spaces were at edges)
                if (trim($commonName) !== '' && preg_match('/\s/', trim($commonName))) {
                    $this->assertStringContainsString(
                        '-',
                        $folderName,
                        'Spaces should be converted to hyphens'
                    );
                }
                
                // Property: No multiple consecutive hyphens
                $this->assertDoesNotMatchRegularExpression(
                    '/--+/',
                    $folderName,
                    'Should not contain multiple consecutive hyphens'
                );
                
                // Clean up
                unlink($testFile);
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 4: Common name sanitization (unicode characters)
     * 
     * For any common name with unicode characters, they should be removed or normalized.
     * 
     * Validates: Requirements 4.3
     */
    public function testProperty4_CommonNameSanitization_UnicodeCharacters(): void
    {
        $this->forAll(
            Generator\elements([
                'Café',
                'Über',
                'Naïve',
                'Résumé',
                '日本語',
                'Москва',
                'العربية',
                'Ελληνικά',
            ])
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create a test file
                $testFile = $this->createTestFile();
                
                // Store media
                $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
                
                // Extract folder name
                $pathParts = explode('/', str_replace('\\', '/', $storedPath));
                $folderName = $pathParts[count($pathParts) - 2];
                
                // Property: Folder name should only contain ASCII alphanumeric, hyphens, underscores
                $this->assertMatchesRegularExpression(
                    '/^[a-z0-9\-_]+$/',
                    $folderName,
                    'Folder name should only contain ASCII characters'
                );
                
                // Property: Folder name should not be empty (should use default if all chars removed)
                $this->assertNotEmpty(
                    $folderName,
                    'Folder name should not be empty'
                );
                
                // Clean up
                unlink($testFile);
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 4: Common name sanitization (empty or whitespace)
     * 
     * For any common name that is empty or only whitespace, a default folder name should be used.
     * 
     * Validates: Requirements 4.3
     */
    public function testProperty4_CommonNameSanitization_EmptyOrWhitespace(): void
    {
        $this->forAll(
            Generator\elements([
                '',
                ' ',
                '   ',
                "\t",
                "\n",
                '!!!',
                '@@@',
                '###',
            ])
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create a test file
                $testFile = $this->createTestFile();
                
                // Store media
                $storedPath = $storage->storeMedia($testFile, $commonName, 'test.jpg');
                
                // Extract folder name
                $pathParts = explode('/', str_replace('\\', '/', $storedPath));
                $folderName = $pathParts[count($pathParts) - 2];
                
                // Property: Folder name should not be empty (should use default)
                $this->assertNotEmpty(
                    $folderName,
                    'Folder name should not be empty, should use default'
                );
                
                // Property: Folder name should be valid
                $this->assertMatchesRegularExpression(
                    '/^[a-z0-9\-_]+$/',
                    $folderName,
                    'Folder name should be valid'
                );
                
                // Clean up
                unlink($testFile);
            });
    }
    
    /**
     * @test
     * Feature: image-gallery-cms, Property 4: Common name sanitization (consistency)
     * 
     * For any common name, sanitization should be consistent (same input produces same output).
     * 
     * Validates: Requirements 4.3
     */
    public function testProperty4_CommonNameSanitization_Consistency(): void
    {
        $this->forAll(
            Generator\elements([
                'Test Name',
                'Another Test!',
                'Special@Chars#Here',
            ])
        )
            ->then(function (string $commonName) {
                $storage = new ImageStorage($this->testStorageDir);
                
                // Create two test files
                $testFile1 = $this->createTestFile();
                $testFile2 = $this->createTestFile();
                
                // Store media twice with same common name
                $storedPath1 = $storage->storeMedia($testFile1, $commonName, 'test1.jpg');
                $storedPath2 = $storage->storeMedia($testFile2, $commonName, 'test2.jpg');
                
                // Extract folder names
                $pathParts1 = explode('/', str_replace('\\', '/', $storedPath1));
                $folderName1 = $pathParts1[count($pathParts1) - 2];
                
                $pathParts2 = explode('/', str_replace('\\', '/', $storedPath2));
                $folderName2 = $pathParts2[count($pathParts2) - 2];
                
                // Property: Same common name should produce same folder name
                $this->assertEquals(
                    $folderName1,
                    $folderName2,
                    'Same common name should produce same sanitized folder name'
                );
                
                // Property: Both files should be in the same folder
                $this->assertEquals(
                    dirname($storedPath1),
                    dirname($storedPath2),
                    'Files with same common name should be in the same folder'
                );
                
                // Clean up
                unlink($testFile1);
                unlink($testFile2);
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
