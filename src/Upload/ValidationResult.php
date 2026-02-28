<?php

namespace ImageGalleryCMS\Upload;

/**
 * Validation Result
 * 
 * Represents the result of file validation.
 */
class ValidationResult
{
    public bool $isValid;
    public ?string $errorMessage;
    public ?string $detectedFormat;
    public ?int $fileSizeBytes;
    public ?string $mediaType;
    
    /**
     * Constructor
     * 
     * @param bool $isValid Whether the file is valid
     * @param string|null $errorMessage Error message if validation failed
     * @param string|null $detectedFormat The detected MIME type
     * @param int|null $fileSizeBytes The file size in bytes
     * @param string|null $mediaType The media type ('image' or 'video')
     */
    public function __construct(
        bool $isValid,
        ?string $errorMessage = null,
        ?string $detectedFormat = null,
        ?int $fileSizeBytes = null,
        ?string $mediaType = null
    ) {
        $this->isValid = $isValid;
        $this->errorMessage = $errorMessage;
        $this->detectedFormat = $detectedFormat;
        $this->fileSizeBytes = $fileSizeBytes;
        $this->mediaType = $mediaType;
    }
}

