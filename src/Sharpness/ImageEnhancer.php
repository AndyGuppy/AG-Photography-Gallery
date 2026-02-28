<?php

namespace ImageGalleryCMS\Sharpness;

use Exception;

/**
 * Image Enhancer
 * 
 * Applies sharpening filters to improve image quality.
 */
class ImageEnhancer
{
    // Sharpening strength presets
    private const STRENGTH_BLURRY = 1.5;
    private const STRENGTH_MODERATE = 1.0;
    private const STRENGTH_SHARP = 0.0; // Skip sharpening
    
    // Unsharp mask parameters
    private const UNSHARP_AMOUNT = 1.5;
    private const UNSHARP_RADIUS = 1.0;
    private const UNSHARP_THRESHOLD = 0;
    
    /**
     * Sharpen image based on sharpness score
     * 
     * @param string $imagePath Path to the image
     * @param float $sharpnessScore Sharpness score (0-100)
     * @return EnhancementResult Enhancement result
     */
    public function sharpenImage(string $imagePath, float $sharpnessScore): EnhancementResult
    {
        // Check if file exists
        if (!file_exists($imagePath)) {
            error_log("ImageEnhancer: File not found: {$imagePath}");
            return new EnhancementResult(false, '', $imagePath, 0.0);
        }
        
        // Determine sharpening strength
        $strength = $this->determineStrength($sharpnessScore);
        
        // Skip sharpening for already-sharp images
        if ($strength === 0.0) {
            return new EnhancementResult(true, $imagePath, $imagePath, 0.0);
        }
        
        // Generate output path
        $sharpenedPath = $this->generateSharpenedPath($imagePath);
        
        try {
            // Try to sharpen using ImageMagick first
            if ($this->isImageMagickAvailable()) {
                $success = $this->sharpenWithImageMagick($imagePath, $sharpenedPath, $strength);
                
                if ($success) {
                    return new EnhancementResult(true, $sharpenedPath, $imagePath, $strength);
                }
            }
            
            // Fallback to GD if available
            if (function_exists('imagecreatefromjpeg')) {
                $success = $this->sharpenWithGD($imagePath, $sharpenedPath, $strength);
                
                if ($success) {
                    return new EnhancementResult(true, $sharpenedPath, $imagePath, $strength);
                }
            }
            
            // If both methods fail, copy original
            error_log("ImageEnhancer: Neither ImageMagick nor GD available for sharpening");
            copy($imagePath, $sharpenedPath);
            return new EnhancementResult(false, $sharpenedPath, $imagePath, 0.0);
            
        } catch (Exception $e) {
            error_log("ImageEnhancer: Error sharpening image: " . $e->getMessage());
            return new EnhancementResult(false, '', $imagePath, 0.0);
        }
    }
    
    /**
     * Determine sharpening strength based on sharpness score
     * 
     * @param float $sharpnessScore Sharpness score (0-100)
     * @return float Sharpening strength
     */
    public function determineStrength(float $sharpnessScore): float
    {
        if ($sharpnessScore < 40) {
            // Blurry: strong sharpening
            return self::STRENGTH_BLURRY;
        } elseif ($sharpnessScore < 70) {
            // Moderate: medium sharpening
            return self::STRENGTH_MODERATE;
        } else {
            // Sharp: skip sharpening
            return self::STRENGTH_SHARP;
        }
    }
    
    /**
     * Sharpen image using ImageMagick
     * 
     * @param string $inputPath Input image path
     * @param string $outputPath Output image path
     * @param float $strength Sharpening strength
     * @return bool Success status
     */
    private function sharpenWithImageMagick(string $inputPath, string $outputPath, float $strength): bool
    {
        // Calculate unsharp mask parameters based on strength
        $amount = self::UNSHARP_AMOUNT * $strength;
        $radius = self::UNSHARP_RADIUS;
        $threshold = self::UNSHARP_THRESHOLD;
        
        // Build ImageMagick command
        // -unsharp {radius}x{sigma}+{amount}+{threshold}
        $command = sprintf(
            'convert %s -unsharp %fx%f+%f+%d %s 2>&1',
            escapeshellarg($inputPath),
            $radius,
            $radius,
            $amount,
            $threshold,
            escapeshellarg($outputPath)
        );
        
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);
        
        if ($returnCode === 0 && file_exists($outputPath)) {
            return true;
        }
        
        if (!empty($output)) {
            error_log("ImageEnhancer: ImageMagick error: " . implode("\n", $output));
        }
        
        return false;
    }
    
    /**
     * Sharpen image using GD library
     * 
     * @param string $inputPath Input image path
     * @param string $outputPath Output image path
     * @param float $strength Sharpening strength
     * @return bool Success status
     */
    private function sharpenWithGD(string $inputPath, string $outputPath, float $strength): bool
    {
        // Load image
        $image = $this->loadImageWithGD($inputPath);
        
        if ($image === false) {
            return false;
        }
        
        // Apply unsharp mask
        $sharpened = $this->applyUnsharpMask($image, $strength, self::UNSHARP_RADIUS, self::UNSHARP_THRESHOLD);
        
        // Save sharpened image
        $success = $this->saveImageWithGD($sharpened, $outputPath);
        
        // Clean up
        imagedestroy($image);
        imagedestroy($sharpened);
        
        return $success;
    }
    
    /**
     * Apply unsharp mask to image
     * 
     * @param resource $image GD image resource
     * @param float $amount Sharpening amount
     * @param float $radius Blur radius
     * @param float $threshold Threshold
     * @return resource Sharpened image resource
     */
    private function applyUnsharpMask($image, float $amount, float $radius, float $threshold)
    {
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Create a copy for the blurred version
        $blurred = imagecreatetruecolor($width, $height);
        imagecopy($blurred, $image, 0, 0, 0, 0, $width, $height);
        
        // Apply Gaussian blur
        imagefilter($blurred, IMG_FILTER_GAUSSIAN_BLUR);
        
        // Create output image
        $sharpened = imagecreatetruecolor($width, $height);
        
        // Apply unsharp mask formula: sharpened = original + amount * (original - blurred)
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $originalRgb = imagecolorat($image, $x, $y);
                $blurredRgb = imagecolorat($blurred, $x, $y);
                
                $originalR = ($originalRgb >> 16) & 0xFF;
                $originalG = ($originalRgb >> 8) & 0xFF;
                $originalB = $originalRgb & 0xFF;
                
                $blurredR = ($blurredRgb >> 16) & 0xFF;
                $blurredG = ($blurredRgb >> 8) & 0xFF;
                $blurredB = $blurredRgb & 0xFF;
                
                // Calculate difference
                $diffR = $originalR - $blurredR;
                $diffG = $originalG - $blurredG;
                $diffB = $originalB - $blurredB;
                
                // Apply threshold
                if (abs($diffR) < $threshold) $diffR = 0;
                if (abs($diffG) < $threshold) $diffG = 0;
                if (abs($diffB) < $threshold) $diffB = 0;
                
                // Apply amount and add to original
                $newR = (int) max(0, min(255, $originalR + $amount * $diffR));
                $newG = (int) max(0, min(255, $originalG + $amount * $diffG));
                $newB = (int) max(0, min(255, $originalB + $amount * $diffB));
                
                $newColor = imagecolorallocate($sharpened, $newR, $newG, $newB);
                imagesetpixel($sharpened, $x, $y, $newColor);
            }
        }
        
        imagedestroy($blurred);
        
        return $sharpened;
    }
    
    /**
     * Generate path for sharpened image
     * 
     * @param string $originalPath Original image path
     * @return string Sharpened image path
     */
    private function generateSharpenedPath(string $originalPath): string
    {
        $pathInfo = pathinfo($originalPath);
        $directory = $pathInfo['dirname'];
        $filename = $pathInfo['filename'];
        $extension = $pathInfo['extension'] ?? 'jpg'; // Default to jpg if no extension
        
        return $directory . '/' . $filename . '_sharpened.' . $extension;
    }
    
    /**
     * Load image using GD
     * 
     * @param string $imagePath Path to image
     * @return resource|false GD image resource or false on failure
     */
    private function loadImageWithGD(string $imagePath)
    {
        $imageInfo = @getimagesize($imagePath);
        
        if ($imageInfo === false) {
            return false;
        }
        
        $mimeType = $imageInfo['mime'];
        
        switch ($mimeType) {
            case 'image/jpeg':
                return @imagecreatefromjpeg($imagePath);
            case 'image/png':
                return @imagecreatefrompng($imagePath);
            case 'image/gif':
                return @imagecreatefromgif($imagePath);
            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    return @imagecreatefromwebp($imagePath);
                }
                return false;
            default:
                return false;
        }
    }
    
    /**
     * Save image using GD
     * 
     * @param resource $image GD image resource
     * @param string $outputPath Output path
     * @return bool Success status
     */
    private function saveImageWithGD($image, string $outputPath): bool
    {
        $extension = strtolower(pathinfo($outputPath, PATHINFO_EXTENSION));
        
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                return imagejpeg($image, $outputPath, 95);
            case 'png':
                return imagepng($image, $outputPath);
            case 'gif':
                return imagegif($image, $outputPath);
            case 'webp':
                if (function_exists('imagewebp')) {
                    return imagewebp($image, $outputPath, 95);
                }
                return false;
            default:
                return false;
        }
    }
    
    /**
     * Check if ImageMagick is available
     * 
     * @return bool
     */
    private function isImageMagickAvailable(): bool
    {
        $output = [];
        $returnCode = 0;
        exec('convert -version 2>&1', $output, $returnCode);
        
        return $returnCode === 0;
    }
}
