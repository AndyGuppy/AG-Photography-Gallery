<?php

namespace ImageGalleryCMS\Sharpness;

/**
 * Sharpness Result
 * 
 * Represents the result of sharpness analysis.
 */
class SharpnessResult
{
    public float $sharpnessScore;  // 0-100 scale
    public bool $needsSharpening;  // true if score < 40
    public string $quality;        // 'sharp', 'moderate', 'blurry'
    
    /**
     * Constructor
     * 
     * @param float $sharpnessScore Sharpness score (0-100)
     * @param bool $needsSharpening Whether image needs sharpening
     * @param string $quality Quality rating
     */
    public function __construct(
        float $sharpnessScore,
        bool $needsSharpening,
        string $quality
    ) {
        $this->sharpnessScore = $sharpnessScore;
        $this->needsSharpening = $needsSharpening;
        $this->quality = $quality;
    }
}
