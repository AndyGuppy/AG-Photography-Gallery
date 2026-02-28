<?php

namespace ImageGalleryCMS\Exif;

use DateTime;

/**
 * EXIF Data
 * 
 * Represents EXIF metadata extracted from an image or video.
 */
class ExifData
{
    public ?string $cameraMake;
    public ?string $cameraModel;
    public ?string $software;
    public ?string $exposureTime;
    public ?string $fNumber;
    public ?string $exposureProgram;
    public ?int $iso;
    public ?string $focalLength;
    public ?string $focalLength35mm;
    public ?string $digitalZoomRatio;
    public ?string $exposureMode;
    public ?string $whiteBalance;
    public ?string $focusMode;
    public ?DateTime $dateTaken;
    public ?GpsCoordinates $gps;
    public array $rawData;
    
    /**
     * Constructor
     * 
     * @param string|null $cameraMake Camera manufacturer
     * @param string|null $cameraModel Camera model
     * @param string|null $exposureTime Exposure time (e.g., "1/250")
     * @param string|null $fNumber F-number (e.g., "f/2.8")
     * @param int|null $iso ISO speed rating
     * @param string|null $focalLength Focal length (e.g., "50mm")
     * @param DateTime|null $dateTaken Date and time the photo was taken
     * @param GpsCoordinates|null $gps GPS coordinates
     * @param array $rawData Raw EXIF data array
     * @param string|null $software Software/firmware version
     * @param string|null $exposureProgram Exposure program mode
     * @param string|null $focalLength35mm Focal length in 35mm equivalent
     * @param string|null $digitalZoomRatio Digital zoom ratio
     * @param string|null $exposureMode Exposure mode
     * @param string|null $whiteBalance White balance setting
     * @param string|null $focusMode Focus mode
     */
    public function __construct(
        ?string $cameraMake = null,
        ?string $cameraModel = null,
        ?string $exposureTime = null,
        ?string $fNumber = null,
        ?int $iso = null,
        ?string $focalLength = null,
        ?DateTime $dateTaken = null,
        ?GpsCoordinates $gps = null,
        array $rawData = [],
        ?string $software = null,
        ?string $exposureProgram = null,
        ?string $focalLength35mm = null,
        ?string $digitalZoomRatio = null,
        ?string $exposureMode = null,
        ?string $whiteBalance = null,
        ?string $focusMode = null
    ) {
        $this->cameraMake = $cameraMake;
        $this->cameraModel = $cameraModel;
        $this->software = $software;
        $this->exposureTime = $exposureTime;
        $this->fNumber = $fNumber;
        $this->exposureProgram = $exposureProgram;
        $this->iso = $iso;
        $this->focalLength = $focalLength;
        $this->focalLength35mm = $focalLength35mm;
        $this->digitalZoomRatio = $digitalZoomRatio;
        $this->exposureMode = $exposureMode;
        $this->whiteBalance = $whiteBalance;
        $this->focusMode = $focusMode;
        $this->dateTaken = $dateTaken;
        $this->gps = $gps;
        $this->rawData = $rawData;
    }
}
