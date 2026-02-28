<?php

namespace ImageGalleryCMS\Video;

use ImageGalleryCMS\Exif\GpsCoordinates;

/**
 * Video Metadata
 * 
 * Represents metadata extracted from a video file.
 */
class VideoMetadata
{
    public float $duration;
    public int $width;
    public int $height;
    public string $codec;
    public float $frameRate;
    public int $bitrate;
    public ?GpsCoordinates $gps;
    
    public function __construct(
        float $duration,
        int $width,
        int $height,
        string $codec,
        float $frameRate,
        int $bitrate,
        ?GpsCoordinates $gps = null
    ) {
        $this->duration = $duration;
        $this->width = $width;
        $this->height = $height;
        $this->codec = $codec;
        $this->frameRate = $frameRate;
        $this->bitrate = $bitrate;
        $this->gps = $gps;
    }
}
