<?php

namespace ImageGalleryCMS\Sharpness;

/**
 * Enhancement Result
 * 
 * Represents the result of image sharpening enhancement.
 */
class EnhancementResult
{
    public bool $success;
    public string $sharpenedPath;
    public string $originalPath;
    public float $appliedStrength;
    
    /**
     * Constructor
     * 
     * @param bool $success Whether enhancement was successful
     * @param string $sharpenedPath Path to sharpened image
     * @param string $originalPath Path to original image
     * @param float $appliedStrength Sharpening strength applied
     */
    public function __construct(
        bool $success,
        string $sharpenedPath,
        string $originalPath,
        float $appliedStrength
    ) {
        $this->success = $success;
        $this->sharpenedPath = $sharpenedPath;
        $this->originalPath = $originalPath;
        $this->appliedStrength = $appliedStrength;
    }
}
