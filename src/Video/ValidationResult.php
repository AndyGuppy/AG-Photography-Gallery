<?php

namespace ImageGalleryCMS\Video;

/**
 * Video Validation Result
 * 
 * Represents the result of video validation.
 */
class ValidationResult
{
    public bool $isValid;
    public ?string $errorMessage;
    
    public function __construct(bool $isValid, ?string $errorMessage = null)
    {
        $this->isValid = $isValid;
        $this->errorMessage = $errorMessage;
    }
}
