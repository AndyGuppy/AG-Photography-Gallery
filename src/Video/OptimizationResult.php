<?php

namespace ImageGalleryCMS\Video;

/**
 * Video Optimization Result
 * 
 * Represents the result of video optimization.
 */
class OptimizationResult
{
    public bool $success;
    public ?string $outputPath;
    public ?string $errorMessage;
    
    public function __construct(bool $success, ?string $outputPath, ?string $errorMessage = null)
    {
        $this->success = $success;
        $this->outputPath = $outputPath;
        $this->errorMessage = $errorMessage;
    }
}
