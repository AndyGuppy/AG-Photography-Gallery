<?php

namespace ImageGalleryCMS\Adjustment;

use Exception;

/**
 * Image Adjuster
 * 
 * Automatically and manually adjusts image quality parameters.
 */
class ImageAdjuster
{
    // Quality thresholds for automatic adjustment
    private const THRESHOLD_LOW = 30;
    private const THRESHOLD_HIGH = 70;
    
    // Maximum automatic adjustment limits
    private const MAX_AUTO_CONTRAST = 30;
    private const MAX_AUTO_BRIGHTNESS = 30;
    private const MAX_AUTO_SATURATION = 20;
    
    /**
     * Analyze and automatically adjust image
     * 
     * @param string $imagePath Path to the image
     * @return AdjustmentResult Adjustment result
     */
    public function analyzeAndAdjust(string $imagePath): AdjustmentResult
    {
        if (!file_exists($imagePath)) {
            error_log("ImageAdjuster: File not found: {$imagePath}");
            return new AdjustmentResult(
                false,
                '',
                $imagePath,
                new AdjustmentParameters(),
                true
            );
        }
        
        try {
            // Analyze image quality
            $analysis = $this->analyzeImageQuality($imagePath);
            
            // Calculate automatic adjustments
            $params = $this->calculateAutoAdjustments($analysis);
            
            // Apply adjustments if needed
            if ($analysis->needsAdjustment) {
                $adjustedPath = $this->generateAdjustedPath($imagePath);
                $success = $this->applyAdjustmentsToFile($imagePath, $adjustedPath, $params);
                
                return new AdjustmentResult(
                    $success,
                    $success ? $adjustedPath : $imagePath,
                    $imagePath,
                    $params,
                    true
                );
            }
            
            // No adjustment needed
            return new AdjustmentResult(
                true,
                $imagePath,
                $imagePath,
                new AdjustmentParameters(),
                true
            );
            
        } catch (Exception $e) {
            error_log("ImageAdjuster: Error: " . $e->getMessage());
            return new AdjustmentResult(
                false,
                '',
                $imagePath,
                new AdjustmentParameters(),
                true
            );
        }
    }
    
    /**
     * Apply manual adjustments
     * 
     * @param string $imagePath Path to the image
     * @param AdjustmentParameters $params Adjustment parameters
     * @return AdjustmentResult Adjustment result
     */
    public function applyManualAdjustments(string $imagePath, AdjustmentParameters $params): AdjustmentResult
    {
        if (!file_exists($imagePath)) {
            error_log("ImageAdjuster: File not found: {$imagePath}");
            return new AdjustmentResult(
                false,
                '',
                $imagePath,
                $params,
                false
            );
        }
        
        try {
            $adjustedPath = $this->generateAdjustedPath($imagePath);
            $success = $this->applyAdjustmentsToFile($imagePath, $adjustedPath, $params);
            
            return new AdjustmentResult(
                $success,
                $success ? $adjustedPath : $imagePath,
                $imagePath,
                $params,
                false
            );
            
        } catch (Exception $e) {
            error_log("ImageAdjuster: Error: " . $e->getMessage());
            return new AdjustmentResult(
                false,
                '',
                $imagePath,
                $params,
                false
            );
        }
    }
    
    /**
     * Generate preview with adjustments
     * 
     * @param string $imagePath Path to the image
     * @param AdjustmentParameters $params Adjustment parameters
     * @return string Path to preview image
     */
    public function generatePreview(string $imagePath, AdjustmentParameters $params): string
    {
        if (!file_exists($imagePath)) {
            return '';
        }
        
        try {
            $previewPath = $this->generatePreviewPath($imagePath);
            
            // Generate preview at higher resolution (max 1200px) for better sharpness visibility
            $this->applyAdjustmentsToFile($imagePath, $previewPath, $params, 1200);
            
            return $previewPath;
            
        } catch (Exception $e) {
            error_log("ImageAdjuster: Preview error: " . $e->getMessage());
            return '';
        }
    }
    
    /**
     * Analyze image quality
     * 
     * @param string $imagePath Path to image
     * @return QualityAnalysis Quality analysis result
     */
    private function analyzeImageQuality(string $imagePath): QualityAnalysis
    {
        // Use ImageMagick identify for analysis if available
        if ($this->isImageMagickAvailable()) {
            return $this->analyzeWithImageMagick($imagePath);
        }
        
        // Fallback to basic analysis
        return new QualityAnalysis(50.0, 50.0, 50.0, 1.0, false);
    }
    
    /**
     * Analyze image using ImageMagick
     * 
     * @param string $imagePath Path to image
     * @return QualityAnalysis Quality analysis
     */
    private function analyzeWithImageMagick(string $imagePath): QualityAnalysis
    {
        $command = sprintf(
            'identify -verbose %s 2>&1',
            escapeshellarg($imagePath)
        );
        
        $output = [];
        exec($command, $output);
        $outputStr = implode("\n", $output);
        
        // Parse statistics
        $contrastScore = 50.0;
        $brightnessScore = 50.0;
        $colorBalance = 50.0;
        $gammaEstimate = 1.0;
        
        // Extract mean (brightness indicator)
        if (preg_match('/mean:\s*([0-9.]+)/i', $outputStr, $matches)) {
            $mean = (float) $matches[1];
            // Normalize to 0-100 scale (typical range 0-65535)
            $brightnessScore = ($mean / 65535) * 100;
        }
        
        // Extract standard deviation (contrast indicator)
        if (preg_match('/standard deviation:\s*([0-9.]+)/i', $outputStr, $matches)) {
            $stdDev = (float) $matches[1];
            // Normalize to 0-100 scale
            $contrastScore = min(100, ($stdDev / 100));
        }
        
        // Determine if adjustment is needed
        $needsAdjustment = (
            $contrastScore < self::THRESHOLD_LOW || $contrastScore > self::THRESHOLD_HIGH ||
            $brightnessScore < self::THRESHOLD_LOW || $brightnessScore > self::THRESHOLD_HIGH
        );
        
        return new QualityAnalysis(
            $contrastScore,
            $brightnessScore,
            $colorBalance,
            $gammaEstimate,
            $needsAdjustment
        );
    }
    
    /**
     * Calculate automatic adjustments
     * 
     * @param QualityAnalysis $analysis Quality analysis
     * @return AdjustmentParameters Adjustment parameters
     */
    private function calculateAutoAdjustments(QualityAnalysis $analysis): AdjustmentParameters
    {
        $contrast = 0.0;
        $brightness = 0.0;
        $saturation = 0.0;
        $gamma = 1.0;
        
        // Conservative contrast adjustment
        if ($analysis->contrastScore < self::THRESHOLD_LOW) {
            $contrast = min(self::MAX_AUTO_CONTRAST, (self::THRESHOLD_LOW - $analysis->contrastScore) / 2);
        } elseif ($analysis->contrastScore > self::THRESHOLD_HIGH) {
            $contrast = -min(self::MAX_AUTO_CONTRAST, ($analysis->contrastScore - self::THRESHOLD_HIGH) / 2);
        }
        
        // Conservative brightness adjustment
        if ($analysis->brightnessScore < self::THRESHOLD_LOW) {
            $brightness = min(self::MAX_AUTO_BRIGHTNESS, (self::THRESHOLD_LOW - $analysis->brightnessScore) / 2);
        } elseif ($analysis->brightnessScore > self::THRESHOLD_HIGH) {
            $brightness = -min(self::MAX_AUTO_BRIGHTNESS, ($analysis->brightnessScore - self::THRESHOLD_HIGH) / 2);
        }
        
        // Gamma adjustment based on estimate
        if ($analysis->gammaEstimate < 0.8) {
            $gamma = 1.2;
        } elseif ($analysis->gammaEstimate > 1.2) {
            $gamma = 0.9;
        }
        
        return new AdjustmentParameters($contrast, $brightness, $saturation, $gamma, 0.0);
    }
    
    /**
     * Apply adjustments to file
     * 
     * @param string $inputPath Input image path
     * @param string $outputPath Output image path
     * @param AdjustmentParameters $params Adjustment parameters
     * @param int|null $maxSize Maximum dimension for preview
     * @return bool Success status
     */
    private function applyAdjustmentsToFile(
        string $inputPath,
        string $outputPath,
        AdjustmentParameters $params,
        ?int $maxSize = null
    ): bool {
        if ($this->isImageMagickAvailable()) {
            return $this->applyWithImageMagick($inputPath, $outputPath, $params, $maxSize);
        }
        
        // Fallback: just copy the file
        return copy($inputPath, $outputPath);
    }
    
    /**
     * Apply adjustments using ImageMagick
     * 
     * @param string $inputPath Input path
     * @param string $outputPath Output path
     * @param AdjustmentParameters $params Parameters
     * @param int|null $maxSize Max dimension
     * @return bool Success
     */
    private function applyWithImageMagick(
        string $inputPath,
        string $outputPath,
        AdjustmentParameters $params,
        ?int $maxSize = null
    ): bool {
        $adjustments = [];
        
        // Resize for preview
        if ($maxSize !== null) {
            $adjustments[] = sprintf('-resize %dx%d>', $maxSize, $maxSize);
        }
        
        // Brightness and contrast
        if ($params->brightness != 0 || $params->contrast != 0) {
            $adjustments[] = sprintf(
                '-brightness-contrast %dx%d',
                (int) $params->brightness,
                (int) $params->contrast
            );
        }
        
        // Saturation
        if ($params->saturation != 0) {
            $satValue = 100 + $params->saturation;
            $adjustments[] = sprintf('-modulate 100,%d,100', (int) $satValue);
        }
        
        // Gamma
        if ($params->gamma != 1.0) {
            $adjustments[] = sprintf('-gamma %f', $params->gamma);
        }
        
        // Sharpness - progressive unsharp mask
        if ($params->sharpness > 0) {
            // Scale sharpness from 0-100 to reasonable values
            // radius x sigma+amount+threshold
            $radius = 0;  // 0 means auto-select
            $sigma = 0.5 + ($params->sharpness / 50);  // 0.5 to 2.5 (moderate)
            $amount = 0.5 + ($params->sharpness / 25); // 0.5 to 4.5 (progressive)
            $threshold = 0.05; // Small threshold to avoid sharpening noise
            
            $adjustments[] = sprintf(
                '-unsharp %dx%f+%f+%f',
                $radius,
                $sigma,
                $amount,
                $threshold
            );
            
            error_log("Applying sharpness: {$params->sharpness}, unsharp params: radius={$radius}, sigma={$sigma}, amount={$amount}, threshold={$threshold}");
        }
        
        $command = sprintf(
            'convert %s %s %s 2>&1',
            escapeshellarg($inputPath),
            implode(' ', $adjustments),
            escapeshellarg($outputPath)
        );
        
        error_log("ImageMagick command: {$command}");
        
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            error_log("ImageMagick error: " . implode("\n", $output));
        }
        
        return $returnCode === 0 && file_exists($outputPath);
    }
    
    /**
     * Generate adjusted image path
     * 
     * @param string $originalPath Original path
     * @return string Adjusted path
     */
    private function generateAdjustedPath(string $originalPath): string
    {
        $pathInfo = pathinfo($originalPath);
        return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_adjusted.' . $pathInfo['extension'];
    }
    
    /**
     * Generate preview image path
     * 
     * @param string $originalPath Original path
     * @return string Preview path
     */
    private function generatePreviewPath(string $originalPath): string
    {
        $pathInfo = pathinfo($originalPath);
        return sys_get_temp_dir() . '/' . $pathInfo['filename'] . '_preview_' . uniqid() . '.' . $pathInfo['extension'];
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
