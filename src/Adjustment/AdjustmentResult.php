<?php

namespace ImageGalleryCMS\Adjustment;

/**
 * Adjustment Result
 * 
 * Represents the result of image adjustment operation.
 */
class AdjustmentResult
{
    public bool $success;
    public string $adjustedPath;
    public string $originalPath;
    public AdjustmentParameters $appliedParams;
    public bool $wasAutomatic;
    
    /**
     * Constructor
     * 
     * @param bool $success Whether adjustment was successful
     * @param string $adjustedPath Path to adjusted image
     * @param string $originalPath Path to original image
     * @param AdjustmentParameters $appliedParams Applied adjustment parameters
     * @param bool $wasAutomatic Whether adjustments were automatic
     */
    public function __construct(
        bool $success,
        string $adjustedPath,
        string $originalPath,
        AdjustmentParameters $appliedParams,
        bool $wasAutomatic
    ) {
        $this->success = $success;
        $this->adjustedPath = $adjustedPath;
        $this->originalPath = $originalPath;
        $this->appliedParams = $appliedParams;
        $this->wasAutomatic = $wasAutomatic;
    }
}
