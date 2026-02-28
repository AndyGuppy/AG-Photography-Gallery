<?php

namespace ImageGalleryCMS\Database;

use DateTime;

/**
 * Data class representing a media record
 */
class MediaRecord
{
    public string $id;              // UUID
    public string $commonName;
    public string $mediaType;       // 'image' or 'video'
    public string $originalFormat;
    public string $filePath;
    public string $thumbnailPath;
    public ?string $sharpenedPath;
    public ?string $adjustedPath;
    public bool $useSharpened;
    public bool $useAdjusted;
    public DateTime $uploadTimestamp;
    public int $fileSizeBytes;
    public ?int $width;
    public ?int $height;
    public ?float $durationSeconds;

    public function __construct(
        string $id,
        string $commonName,
        string $mediaType,
        string $originalFormat,
        string $filePath,
        string $thumbnailPath,
        int $fileSizeBytes,
        ?string $sharpenedPath = null,
        ?string $adjustedPath = null,
        bool $useSharpened = false,
        bool $useAdjusted = false,
        ?DateTime $uploadTimestamp = null,
        ?int $width = null,
        ?int $height = null,
        ?float $durationSeconds = null
    ) {
        $this->id = $id;
        $this->commonName = $commonName;
        $this->mediaType = $mediaType;
        $this->originalFormat = $originalFormat;
        $this->filePath = $filePath;
        $this->thumbnailPath = $thumbnailPath;
        $this->sharpenedPath = $sharpenedPath;
        $this->adjustedPath = $adjustedPath;
        $this->useSharpened = $useSharpened;
        $this->useAdjusted = $useAdjusted;
        $this->uploadTimestamp = $uploadTimestamp ?? new DateTime();
        $this->fileSizeBytes = $fileSizeBytes;
        $this->width = $width;
        $this->height = $height;
        $this->durationSeconds = $durationSeconds;
    }
}
