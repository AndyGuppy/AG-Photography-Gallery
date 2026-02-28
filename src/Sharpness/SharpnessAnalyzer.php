<?php

namespace ImageGalleryCMS\Sharpness;

use Exception;

/**
 * Sharpness Analyzer
 * 
 * Evaluates image sharpness quality using edge detection.
 */
class SharpnessAnalyzer
{
    // Sharpness thresholds
    private const THRESHOLD_BLURRY = 40;
    private const THRESHOLD_SHARP = 70;
    
    /**
     * Analyze image sharpness
     * 
     * @param string $imagePath Path to the image file
     * @return SharpnessResult Sharpness analysis result
     */
    public function analyzeSharpness(string $imagePath): SharpnessResult
    {
        // Check if file exists
        if (!file_exists($imagePath)) {
            error_log("SharpnessAnalyzer: File not found: {$imagePath}");
            // Return default result for missing file
            return new SharpnessResult(0.0, true, 'blurry');
        }
        
        try {
            // Calculate sharpness score using Laplacian variance
            $score = $this->calculateSharpnessScore($imagePath);
            
            // Determine quality rating
            $quality = $this->determineQuality($score);
            
            // Determine if sharpening is needed
            $needsSharpening = $score < self::THRESHOLD_BLURRY;
            
            return new SharpnessResult($score, $needsSharpening, $quality);
            
        } catch (Exception $e) {
            error_log("SharpnessAnalyzer: Error analyzing sharpness: " . $e->getMessage());
            // Return default result on error
            return new SharpnessResult(0.0, true, 'blurry');
        }
    }
    
    /**
     * Calculate sharpness score using Laplacian variance
     * 
     * @param string $imagePath Path to image
     * @return float Sharpness score (0-100)
     */
    private function calculateSharpnessScore(string $imagePath): float
    {
        // Try to use GD if available
        if (function_exists('imagecreatefromjpeg')) {
            return $this->calculateWithGD($imagePath);
        }
        
        // Try to use ImageMagick if available
        if ($this->isImageMagickAvailable()) {
            return $this->calculateWithImageMagick($imagePath);
        }
        
        // Fallback: estimate based on file size and dimensions
        error_log("SharpnessAnalyzer: Neither GD nor ImageMagick available, using fallback");
        return $this->calculateFallback($imagePath);
    }
    
    /**
     * Calculate sharpness using GD library
     * 
     * @param string $imagePath Path to image
     * @return float Sharpness score
     */
    private function calculateWithGD(string $imagePath): float
    {
        // Load image
        $image = $this->loadImageWithGD($imagePath);
        
        if ($image === false) {
            return 0.0;
        }
        
        // Get image dimensions
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Resize to max 1024px for performance
        if ($width > 1024 || $height > 1024) {
            $image = $this->resizeImage($image, 1024);
            $width = imagesx($image);
            $height = imagesy($image);
        }
        
        // Convert to grayscale for edge detection
        imagefilter($image, IMG_FILTER_GRAYSCALE);
        
        // Calculate Laplacian variance
        $variance = $this->calculateLaplacianVariance($image);
        
        // Clean up
        imagedestroy($image);
        
        // Normalize to 0-100 scale
        // Typical variance values range from 0 to ~500 for photos
        $score = min(100, ($variance / 5));
        
        return $score;
    }
    
    /**
     * Calculate Laplacian variance for edge detection
     * 
     * @param resource $image GD image resource
     * @return float Variance value
     */
    private function calculateLaplacianVariance($image): float
    {
        $width = imagesx($image);
        $height = imagesy($image);
        
        // Laplacian kernel
        $kernel = [
            [0, 1, 0],
            [1, -4, 1],
            [0, 1, 0]
        ];
        
        $laplacianValues = [];
        
        // Apply Laplacian operator
        for ($y = 1; $y < $height - 1; $y++) {
            for ($x = 1; $x < $width - 1; $x++) {
                $sum = 0;
                
                // Apply kernel
                for ($ky = -1; $ky <= 1; $ky++) {
                    for ($kx = -1; $kx <= 1; $kx++) {
                        $rgb = imagecolorat($image, $x + $kx, $y + $ky);
                        $gray = $rgb & 0xFF; // Get blue channel (grayscale)
                        $sum += $gray * $kernel[$ky + 1][$kx + 1];
                    }
                }
                
                $laplacianValues[] = $sum;
            }
        }
        
        // Calculate variance
        if (empty($laplacianValues)) {
            return 0.0;
        }
        
        $mean = array_sum($laplacianValues) / count($laplacianValues);
        $variance = 0;
        
        foreach ($laplacianValues as $value) {
            $variance += pow($value - $mean, 2);
        }
        
        $variance /= count($laplacianValues);
        
        return $variance;
    }
    
    /**
     * Calculate sharpness using ImageMagick
     * 
     * @param string $imagePath Path to image
     * @return float Sharpness score
     */
    private function calculateWithImageMagick(string $imagePath): float
    {
        // Use ImageMagick's identify command to get image statistics
        $command = sprintf(
            'identify -verbose %s 2>&1',
            escapeshellarg($imagePath)
        );
        
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            return 0.0;
        }
        
        // Parse output for standard deviation (indicator of sharpness)
        $outputStr = implode("\n", $output);
        
        if (preg_match('/standard deviation:\s*([0-9.]+)/i', $outputStr, $matches)) {
            $stdDev = (float) $matches[1];
            // Normalize to 0-100 scale
            // Typical std dev ranges from 0 to ~10000
            $score = min(100, ($stdDev / 100));
            return $score;
        }
        
        return 50.0; // Default moderate score
    }
    
    /**
     * Fallback sharpness calculation
     * 
     * @param string $imagePath Path to image
     * @return float Estimated sharpness score
     */
    private function calculateFallback(string $imagePath): float
    {
        // Simple heuristic based on file size
        // Sharper images tend to have more detail and larger file sizes
        $fileSize = filesize($imagePath);
        
        // Get image dimensions if possible
        $imageInfo = @getimagesize($imagePath);
        
        if ($imageInfo !== false) {
            $width = $imageInfo[0];
            $height = $imageInfo[1];
            $pixels = $width * $height;
            
            // Calculate bytes per pixel
            $bytesPerPixel = $fileSize / $pixels;
            
            // Typical JPEG: 0.5-2 bytes per pixel
            // Higher values suggest more detail/sharpness
            $score = min(100, ($bytesPerPixel * 50));
            
            return $score;
        }
        
        // If we can't get dimensions, return moderate score
        return 50.0;
    }
    
    /**
     * Determine quality rating from score
     * 
     * @param float $score Sharpness score
     * @return string Quality rating
     */
    private function determineQuality(float $score): string
    {
        if ($score < self::THRESHOLD_BLURRY) {
            return 'blurry';
        } elseif ($score < self::THRESHOLD_SHARP) {
            return 'moderate';
        } else {
            return 'sharp';
        }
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
     * Resize image maintaining aspect ratio
     * 
     * @param resource $image GD image resource
     * @param int $maxSize Maximum dimension
     * @return resource Resized image resource
     */
    private function resizeImage($image, int $maxSize)
    {
        $width = imagesx($image);
        $height = imagesy($image);
        
        $ratio = min($maxSize / $width, $maxSize / $height);
        $newWidth = (int) ($width * $ratio);
        $newHeight = (int) ($height * $ratio);
        
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        return $resized;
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
        exec('identify -version 2>&1', $output, $returnCode);
        
        return $returnCode === 0;
    }
    
    /**
     * Detect edges in image (helper method)
     * 
     * @param resource $image GD image resource
     * @return array Edge map
     */
    private function detectEdges($image): array
    {
        // Apply edge detection filter
        imagefilter($image, IMG_FILTER_EDGEDETECT);
        
        $width = imagesx($image);
        $height = imagesy($image);
        
        $edges = [];
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $gray = $rgb & 0xFF;
                $edges[] = $gray;
            }
        }
        
        return $edges;
    }
}
