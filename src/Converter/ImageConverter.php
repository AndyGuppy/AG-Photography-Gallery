<?php

namespace ImageGalleryCMS\Converter;

use Exception;

/**
 * Image Converter
 * 
 * Converts RAW and NEF formats to JPEG while preserving quality.
 */
class ImageConverter
{
    // Supported RAW formats
    private const SUPPORTED_RAW_FORMATS = [
        'nef' => 'Nikon NEF',
        'cr2' => 'Canon CR2',
        'arw' => 'Sony ARW',
        'dng' => 'Adobe DNG',
        'raf' => 'Fujifilm RAF',
        'orf' => 'Olympus ORF',
    ];
    
    // MIME type to extension mapping
    private const MIME_TO_EXTENSION = [
        'image/x-nikon-nef' => 'nef',
        'image/x-canon-cr2' => 'cr2',
        'image/x-sony-arw' => 'arw',
        'image/x-adobe-dng' => 'dng',
        'image/x-fuji-raf' => 'raf',
        'image/x-olympus-orf' => 'orf',
    ];
    
    private ?string $imageMagickPath = null;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->imageMagickPath = $this->findImageMagick();
    }
    
    /**
     * Convert RAW image to JPEG
     * 
     * @param string $rawPath Path to the RAW image file
     * @param string $outputPath Path where the JPEG should be saved
     * @return ConversionResult
     */
    public function convertToJpeg(string $rawPath, string $outputPath): ConversionResult
    {
        // Check if input file exists
        if (!file_exists($rawPath)) {
            return new ConversionResult(
                false,
                '',
                '',
                "Input file does not exist: {$rawPath}"
            );
        }
        
        // Detect original format
        $originalFormat = $this->detectFormat($rawPath);
        
        if ($originalFormat === null) {
            return new ConversionResult(
                false,
                '',
                '',
                'Could not detect RAW format'
            );
        }
        
        // Check if format is supported
        if (!$this->supportsFormat($originalFormat)) {
            return new ConversionResult(
                false,
                '',
                $originalFormat,
                "Unsupported RAW format: {$originalFormat}"
            );
        }
        
        // Check if ImageMagick is available
        if ($this->imageMagickPath === null) {
            return new ConversionResult(
                false,
                '',
                $originalFormat,
                'ImageMagick is not available. Cannot convert RAW images.'
            );
        }
        
        try {
            // Perform conversion using ImageMagick
            $success = $this->convertWithImageMagick($rawPath, $outputPath);
            
            if ($success) {
                return new ConversionResult(
                    true,
                    $outputPath,
                    $originalFormat,
                    null
                );
            } else {
                return new ConversionResult(
                    false,
                    '',
                    $originalFormat,
                    'ImageMagick conversion failed'
                );
            }
            
        } catch (Exception $e) {
            error_log("ImageConverter: Conversion error: " . $e->getMessage());
            return new ConversionResult(
                false,
                '',
                $originalFormat,
                'Conversion failed: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Check if a format is supported
     * 
     * @param string $format File extension or MIME type
     * @return bool
     */
    public function supportsFormat(string $format): bool
    {
        $format = strtolower($format);
        
        // Check if it's a file extension
        if (isset(self::SUPPORTED_RAW_FORMATS[$format])) {
            return true;
        }
        
        // Check if it's a MIME type
        if (isset(self::MIME_TO_EXTENSION[$format])) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Extract metadata from RAW file
     * 
     * Note: This is a placeholder. In practice, EXIF should be extracted
     * before conversion using ExifExtractor.
     * 
     * @param string $rawPath Path to RAW file
     * @return array Metadata array
     */
    private function extractRawMetadata(string $rawPath): array
    {
        // Placeholder for RAW metadata extraction
        // In practice, use ExifExtractor before conversion
        return [];
    }
    
    /**
     * Convert RAW to JPEG using ImageMagick
     * 
     * @param string $rawPath Path to RAW file
     * @param string $outputPath Path for output JPEG
     * @return bool Success status
     */
    private function convertWithImageMagick(string $rawPath, string $outputPath): bool
    {
        // Build ImageMagick command
        // -quality 95: High quality JPEG output
        // -colorspace sRGB: Standard color space
        $command = sprintf(
            '%s %s -quality 95 -colorspace sRGB %s 2>&1',
            escapeshellcmd($this->imageMagickPath),
            escapeshellarg($rawPath),
            escapeshellarg($outputPath)
        );
        
        // Execute conversion
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);
        
        // Check if conversion was successful
        if ($returnCode === 0 && file_exists($outputPath)) {
            return true;
        }
        
        // Log error output
        if (!empty($output)) {
            error_log("ImageConverter: ImageMagick error: " . implode("\n", $output));
        }
        
        return false;
    }
    
    /**
     * Detect RAW format from file
     * 
     * @param string $filePath Path to file
     * @return string|null Format extension or null if not detected
     */
    private function detectFormat(string $filePath): ?string
    {
        // Get file extension
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        // Check if extension is a known RAW format
        if (isset(self::SUPPORTED_RAW_FORMATS[$extension])) {
            return $extension;
        }
        
        // Try to detect MIME type
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $filePath);
            finfo_close($finfo);
            
            if (isset(self::MIME_TO_EXTENSION[$mimeType])) {
                return self::MIME_TO_EXTENSION[$mimeType];
            }
        }
        
        return null;
    }
    
    /**
     * Find ImageMagick executable
     * 
     * @return string|null Path to ImageMagick convert command or null if not found
     */
    private function findImageMagick(): ?string
    {
        // Try common locations and names
        $paths = [
            'convert',
            'magick',
            '/usr/bin/convert',
            '/usr/local/bin/convert',
            '/opt/local/bin/convert',
            'C:\\Program Files\\ImageMagick\\convert.exe',
            'C:\\Program Files\\ImageMagick\\magick.exe',
        ];
        
        foreach ($paths as $path) {
            $output = [];
            $returnCode = 0;
            
            // Test if command exists
            $testCommand = sprintf('%s -version 2>&1', escapeshellcmd($path));
            exec($testCommand, $output, $returnCode);
            
            if ($returnCode === 0 && !empty($output)) {
                // Check if output contains "ImageMagick"
                $outputStr = implode(' ', $output);
                if (stripos($outputStr, 'imagemagick') !== false) {
                    return $path;
                }
            }
        }
        
        return null;
    }
    
    /**
     * Get list of supported RAW formats
     * 
     * @return array Array of format extensions and their descriptions
     */
    public function getSupportedFormats(): array
    {
        return self::SUPPORTED_RAW_FORMATS;
    }
}
