<?php

namespace ImageGalleryCMS\Upload;

/**
 * Upload Result
 * 
 * Represents the result of a file upload operation.
 */
class UploadResult
{
    public bool $success;
    public ?string $mediaId;
    public ?string $errorMessage;
    public array $metadata;
    
    /**
     * Constructor
     * 
     * @param bool $success Whether the upload was successful
     * @param string|null $mediaId The generated media ID (UUID)
     * @param string|null $errorMessage Error message if upload failed
     * @param array $metadata Additional metadata about the upload
     */
    public function __construct(
        bool $success,
        ?string $mediaId,
        ?string $errorMessage = null,
        array $metadata = []
    ) {
        $this->success = $success;
        $this->mediaId = $mediaId;
        $this->errorMessage = $errorMessage;
        $this->metadata = $metadata;
    }
}

