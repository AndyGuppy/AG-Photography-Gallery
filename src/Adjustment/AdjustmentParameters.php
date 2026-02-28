<?php

namespace ImageGalleryCMS\Adjustment;

/**
 * Adjustment Parameters
 * 
 * Represents image adjustment parameters.
 */
class AdjustmentParameters
{
    public float $contrast;      // -100 to +100
    public float $brightness;    // -100 to +100
    public float $saturation;    // -100 to +100
    public float $gamma;         // 0.1 to 3.0
    public float $sharpness;     // 0 to 100
    
    /**
     * Constructor
     * 
     * @param float $contrast Contrast adjustment (-100 to +100)
     * @param float $brightness Brightness adjustment (-100 to +100)
     * @param float $saturation Saturation adjustment (-100 to +100)
     * @param float $gamma Gamma correction (0.1 to 3.0)
     * @param float $sharpness Sharpness adjustment (0 to 100)
     */
    public function __construct(
        float $contrast = 0.0,
        float $brightness = 0.0,
        float $saturation = 0.0,
        float $gamma = 1.0,
        float $sharpness = 0.0
    ) {
        $this->contrast = $contrast;
        $this->brightness = $brightness;
        $this->saturation = $saturation;
        $this->gamma = $gamma;
        $this->sharpness = $sharpness;
    }
}
