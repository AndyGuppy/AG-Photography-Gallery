<?php

namespace ImageGalleryCMS\Exif;

/**
 * GPS Coordinates
 * 
 * Represents geographic coordinates extracted from EXIF data.
 */
class GpsCoordinates
{
    public float $latitude;
    public float $longitude;
    public ?float $altitude;
    
    /**
     * Constructor
     * 
     * @param float $latitude Latitude in decimal degrees
     * @param float $longitude Longitude in decimal degrees
     * @param float|null $altitude Altitude in meters (optional)
     */
    public function __construct(
        float $latitude,
        float $longitude,
        ?float $altitude = null
    ) {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->altitude = $altitude;
    }
}
