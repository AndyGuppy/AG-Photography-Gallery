<?php

namespace ImageGalleryCMS\Converter;

/**
 * Conversion Result
 * 
 * Represents the result of a RAW to JPEG conversion operation.
 */
class ConversionResult
{
    public bool $success;
    public string $outputPath;
    public string $originalFormat;
    public ?string $errorMessage;
    
    /**
     * Constructor
     * 
     * @param bool $success Whether the conversion was successful
     * @param string $outputPath Path to the converted JPEG file
     * @param string $originalFormat Original RAW format
     * @param string|null $errorMessage Error message if conversion failed
     */
    public function __construct(
        bool $success,
        string $outputPath,
        string $originalFormat,
        ?string $errorMessage = null
    ) {
        $this->success = $success;
        $this->outputPath = $outputPath;
        $this->originalFormat = $originalFormat;
        $this->errorMessage = $errorMessage;
    }
}
