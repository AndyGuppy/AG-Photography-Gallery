<?php

namespace ImageGalleryCMS\Adjustment;

/**
 * Quality Analysis
 * 
 * Represents the result of image quality analysis.
 */
class QualityAnalysis
{
    public float $contrastScore;      // 0-100
    public float $brightnessScore;    // 0-100
    public float $colorBalance;       // 0-100
    public float $gammaEstimate;      // estimated gamma value
    public bool $needsAdjustment;
    
    /**
     * Constructor
     * 
     * @param float $contrastScore Contrast quality score (0-100)
     * @param float $brightnessScore Brightness quality score (0-100)
     * @param float $colorBalance Color balance score (0-100)
     * @param float $gammaEstimate Estimated gamma value
     * @param bool $needsAdjustment Whether image needs adjustment
     */
    public function __construct(
        float $contrastScore,
        float $brightnessScore,
        float $colorBalance,
        float $gammaEstimate,
        bool $needsAdjustment
    ) {
        $this->contrastScore = $contrastScore;
        $this->brightnessScore = $brightnessScore;
        $this->colorBalance = $colorBalance;
        $this->gammaEstimate = $gammaEstimate;
        $this->needsAdjustment = $needsAdjustment;
    }
}
