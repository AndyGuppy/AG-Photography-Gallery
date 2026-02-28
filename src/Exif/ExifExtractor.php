<?php

namespace ImageGalleryCMS\Exif;

use DateTime;
use Exception;

/**
 * EXIF Extractor
 * 
 * Extracts and parses EXIF metadata from images and videos.
 */
class ExifExtractor
{
    /**
     * Extract EXIF data from an image file
     * 
     * @param string $imagePath Path to the image file
     * @return ExifData Extracted EXIF data
     */
    public function extractFromImage(string $imagePath): ExifData
    {
        // Check if file exists
        if (!file_exists($imagePath)) {
            error_log("ExifExtractor: File not found: {$imagePath}");
            return new ExifData();
        }
        
        // Check if exif_read_data function is available
        if (!function_exists('exif_read_data')) {
            error_log("ExifExtractor: exif_read_data function not available");
            return new ExifData();
        }
        
        try {
            // Suppress warnings for corrupted EXIF data
            $exifData = @exif_read_data($imagePath, null, true);
            
            // If EXIF extraction failed or returned false
            if ($exifData === false || !is_array($exifData)) {
                error_log("ExifExtractor: No EXIF data found in {$imagePath}");
                return new ExifData();
            }
            
            // Extract camera information
            $cameraMake = $this->extractCameraMake($exifData);
            $cameraModel = $this->extractCameraModel($exifData);
            $software = $this->extractSoftware($exifData);
            
            // Extract exposure settings
            $exposureTime = $this->extractExposureTime($exifData);
            $fNumber = $this->extractFNumber($exifData);
            $exposureProgram = $this->extractExposureProgram($exifData);
            $iso = $this->extractIso($exifData);
            $focalLength = $this->extractFocalLength($exifData);
            $focalLength35mm = $this->extractFocalLength35mm($exifData);
            $digitalZoomRatio = $this->extractDigitalZoomRatio($exifData);
            $exposureMode = $this->extractExposureMode($exifData);
            $whiteBalance = $this->extractWhiteBalance($exifData);
            $focusMode = $this->extractFocusMode($exifData);
            
            // Extract date taken
            $dateTaken = $this->extractDateTaken($exifData);
            
            // Extract GPS coordinates
            $gps = $this->parseGpsCoordinates($exifData);
            
            return new ExifData(
                $cameraMake,
                $cameraModel,
                $exposureTime,
                $fNumber,
                $iso,
                $focalLength,
                $dateTaken,
                $gps,
                $exifData,
                $software,
                $exposureProgram,
                $focalLength35mm,
                $digitalZoomRatio,
                $exposureMode,
                $whiteBalance,
                $focusMode
            );
            
        } catch (Exception $e) {
            // Handle corrupted EXIF data gracefully
            error_log("ExifExtractor: Error extracting EXIF data from {$imagePath}: " . $e->getMessage());
            return new ExifData();
        }
    }
    
    /**
     * Extract EXIF data from a video file
     * 
     * Note: This is a placeholder for future video support.
     * Video EXIF extraction typically requires FFmpeg or similar tools.
     * 
     * @param string $videoPath Path to the video file
     * @return ExifData Extracted EXIF data
     */
    public function extractFromVideo(string $videoPath): ExifData
    {
        // Placeholder for video EXIF extraction
        // This would typically use FFmpeg to extract metadata
        error_log("ExifExtractor: Video EXIF extraction not yet implemented");
        return new ExifData();
    }
    
    /**
     * Parse GPS coordinates from EXIF data
     * 
     * @param array $exifData Raw EXIF data array
     * @return GpsCoordinates|null GPS coordinates or null if not available
     */
    public function parseGpsCoordinates(array $exifData): ?GpsCoordinates
    {
        // Check if GPS data exists
        if (!isset($exifData['GPS'])) {
            return null;
        }
        
        $gpsData = $exifData['GPS'];
        
        // Check for required GPS fields
        if (!isset($gpsData['GPSLatitude']) || !isset($gpsData['GPSLongitude']) ||
            !isset($gpsData['GPSLatitudeRef']) || !isset($gpsData['GPSLongitudeRef'])) {
            return null;
        }
        
        try {
            // Convert latitude from degrees/minutes/seconds to decimal
            $latitude = $this->convertGpsToDecimal(
                $gpsData['GPSLatitude'],
                $gpsData['GPSLatitudeRef']
            );
            
            // Convert longitude from degrees/minutes/seconds to decimal
            $longitude = $this->convertGpsToDecimal(
                $gpsData['GPSLongitude'],
                $gpsData['GPSLongitudeRef']
            );
            
            // Extract altitude if available
            $altitude = null;
            if (isset($gpsData['GPSAltitude'])) {
                $altitude = $this->convertGpsAltitude($gpsData['GPSAltitude']);
                
                // Apply altitude reference (0 = above sea level, 1 = below sea level)
                if (isset($gpsData['GPSAltitudeRef']) && $gpsData['GPSAltitudeRef'] == 1) {
                    $altitude = -$altitude;
                }
            }
            
            return new GpsCoordinates($latitude, $longitude, $altitude);
            
        } catch (Exception $e) {
            error_log("ExifExtractor: Error parsing GPS coordinates: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Convert GPS coordinate from degrees/minutes/seconds to decimal
     * 
     * @param array $coordinate GPS coordinate array [degrees, minutes, seconds]
     * @param string $ref Reference (N/S for latitude, E/W for longitude)
     * @return float Decimal coordinate
     */
    private function convertGpsToDecimal(array $coordinate, string $ref): float
    {
        // Extract degrees, minutes, seconds
        $degrees = $this->evaluateFraction($coordinate[0]);
        $minutes = $this->evaluateFraction($coordinate[1]);
        $seconds = $this->evaluateFraction($coordinate[2]);
        
        // Convert to decimal
        $decimal = $degrees + ($minutes / 60) + ($seconds / 3600);
        
        // Apply reference (negative for South and West)
        if ($ref === 'S' || $ref === 'W') {
            $decimal = -$decimal;
        }
        
        return $decimal;
    }
    
    /**
     * Convert GPS altitude from fraction to decimal
     * 
     * @param string|float $altitude GPS altitude value
     * @return float Altitude in meters
     */
    private function convertGpsAltitude($altitude): float
    {
        return $this->evaluateFraction($altitude);
    }
    
    /**
     * Evaluate a fraction string or return the numeric value
     * 
     * EXIF data often stores values as fractions (e.g., "100/1")
     * 
     * @param mixed $value The value to evaluate
     * @return float The numeric value
     */
    private function evaluateFraction($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        
        if (is_string($value) && strpos($value, '/') !== false) {
            $parts = explode('/', $value);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1]) && $parts[1] != 0) {
                return (float) $parts[0] / (float) $parts[1];
            }
        }
        
        return 0.0;
    }
    
    /**
     * Extract camera make from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Camera make
     */
    private function extractCameraMake(array $exifData): ?string
    {
        if (isset($exifData['IFD0']['Make'])) {
            return trim($exifData['IFD0']['Make']);
        }
        
        if (isset($exifData['Make'])) {
            return trim($exifData['Make']);
        }
        
        return null;
    }
    
    /**
     * Extract camera model from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Camera model
     */
    private function extractCameraModel(array $exifData): ?string
    {
        if (isset($exifData['IFD0']['Model'])) {
            return trim($exifData['IFD0']['Model']);
        }
        
        if (isset($exifData['Model'])) {
            return trim($exifData['Model']);
        }
        
        return null;
    }
    
    /**
     * Extract exposure time from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Exposure time (e.g., "1/250")
     */
    private function extractExposureTime(array $exifData): ?string
    {
        if (isset($exifData['EXIF']['ExposureTime'])) {
            return $exifData['EXIF']['ExposureTime'];
        }
        
        if (isset($exifData['ExposureTime'])) {
            return $exifData['ExposureTime'];
        }
        
        return null;
    }
    
    /**
     * Extract F-number from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null F-number (e.g., "f/2.8")
     */
    private function extractFNumber(array $exifData): ?string
    {
        $fNumber = null;
        
        if (isset($exifData['EXIF']['FNumber'])) {
            $fNumber = $exifData['EXIF']['FNumber'];
        } elseif (isset($exifData['FNumber'])) {
            $fNumber = $exifData['FNumber'];
        }
        
        if ($fNumber !== null) {
            // Convert fraction to decimal and format
            $value = $this->evaluateFraction($fNumber);
            return 'f/' . number_format($value, 1);
        }
        
        return null;
    }
    
    /**
     * Extract ISO from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return int|null ISO speed rating
     */
    private function extractIso(array $exifData): ?int
    {
        if (isset($exifData['EXIF']['ISOSpeedRatings'])) {
            return (int) $exifData['EXIF']['ISOSpeedRatings'];
        }
        
        if (isset($exifData['ISOSpeedRatings'])) {
            return (int) $exifData['ISOSpeedRatings'];
        }
        
        return null;
    }
    
    /**
     * Extract focal length from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Focal length (e.g., "50mm")
     */
    private function extractFocalLength(array $exifData): ?string
    {
        $focalLength = null;
        
        if (isset($exifData['EXIF']['FocalLength'])) {
            $focalLength = $exifData['EXIF']['FocalLength'];
        } elseif (isset($exifData['FocalLength'])) {
            $focalLength = $exifData['FocalLength'];
        }
        
        if ($focalLength !== null) {
            // Convert fraction to decimal and format
            $value = $this->evaluateFraction($focalLength);
            return number_format($value, 1) . 'mm';
        }
        
        return null;
    }
    
    /**
     * Extract date taken from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return DateTime|null Date and time the photo was taken
     */
    private function extractDateTaken(array $exifData): ?DateTime
    {
        $dateString = null;
        
        // Try different EXIF date fields
        if (isset($exifData['EXIF']['DateTimeOriginal'])) {
            $dateString = $exifData['EXIF']['DateTimeOriginal'];
        } elseif (isset($exifData['DateTimeOriginal'])) {
            $dateString = $exifData['DateTimeOriginal'];
        } elseif (isset($exifData['EXIF']['DateTime'])) {
            $dateString = $exifData['EXIF']['DateTime'];
        } elseif (isset($exifData['IFD0']['DateTime'])) {
            $dateString = $exifData['IFD0']['DateTime'];
        } elseif (isset($exifData['DateTime'])) {
            $dateString = $exifData['DateTime'];
        }
        
        if ($dateString === null) {
            return null;
        }
        
        try {
            // EXIF date format is typically "YYYY:MM:DD HH:MM:SS"
            // Convert to standard format for DateTime parsing
            $dateString = str_replace(':', '-', substr($dateString, 0, 10)) . substr($dateString, 10);
            return new DateTime($dateString);
        } catch (Exception $e) {
            error_log("ExifExtractor: Error parsing date: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Extract software from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Software/firmware version
     */
    private function extractSoftware(array $exifData): ?string
    {
        if (isset($exifData['IFD0']['Software'])) {
            return trim($exifData['IFD0']['Software']);
        }
        
        if (isset($exifData['Software'])) {
            return trim($exifData['Software']);
        }
        
        return null;
    }
    
    /**
     * Extract exposure program from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Exposure program mode
     */
    private function extractExposureProgram(array $exifData): ?string
    {
        $program = null;
        
        if (isset($exifData['EXIF']['ExposureProgram'])) {
            $program = $exifData['EXIF']['ExposureProgram'];
        } elseif (isset($exifData['ExposureProgram'])) {
            $program = $exifData['ExposureProgram'];
        }
        
        if ($program !== null) {
            // Convert numeric codes to readable names
            $programs = [
                0 => 'Not defined',
                1 => 'Manual',
                2 => 'Program AE',
                3 => 'Aperture priority',
                4 => 'Shutter priority',
                5 => 'Creative program',
                6 => 'Action program',
                7 => 'Portrait mode',
                8 => 'Landscape mode'
            ];
            
            return $programs[$program] ?? "Unknown ($program)";
        }
        
        return null;
    }
    
    /**
     * Extract focal length in 35mm equivalent from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Focal length in 35mm format
     */
    private function extractFocalLength35mm(array $exifData): ?string
    {
        $focalLength35mm = null;
        
        if (isset($exifData['EXIF']['FocalLengthIn35mmFilm'])) {
            $focalLength35mm = $exifData['EXIF']['FocalLengthIn35mmFilm'];
        } elseif (isset($exifData['FocalLengthIn35mmFilm'])) {
            $focalLength35mm = $exifData['FocalLengthIn35mmFilm'];
        }
        
        if ($focalLength35mm !== null && $focalLength35mm > 0) {
            return $focalLength35mm . 'mm';
        }
        
        return null;
    }
    
    /**
     * Extract digital zoom ratio from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Digital zoom ratio
     */
    private function extractDigitalZoomRatio(array $exifData): ?string
    {
        $zoomRatio = null;
        
        if (isset($exifData['EXIF']['DigitalZoomRatio'])) {
            $zoomRatio = $exifData['EXIF']['DigitalZoomRatio'];
        } elseif (isset($exifData['DigitalZoomRatio'])) {
            $zoomRatio = $exifData['DigitalZoomRatio'];
        }
        
        if ($zoomRatio !== null) {
            $value = $this->evaluateFraction($zoomRatio);
            return number_format($value, 2) . 'x';
        }
        
        return null;
    }
    
    /**
     * Extract exposure mode from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Exposure mode
     */
    private function extractExposureMode(array $exifData): ?string
    {
        $mode = null;
        
        if (isset($exifData['EXIF']['ExposureMode'])) {
            $mode = $exifData['EXIF']['ExposureMode'];
        } elseif (isset($exifData['ExposureMode'])) {
            $mode = $exifData['ExposureMode'];
        }
        
        if ($mode !== null) {
            $modes = [
                0 => 'Auto',
                1 => 'Manual',
                2 => 'Auto bracket'
            ];
            
            return $modes[$mode] ?? "Unknown ($mode)";
        }
        
        return null;
    }
    
    /**
     * Extract white balance from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null White balance setting
     */
    private function extractWhiteBalance(array $exifData): ?string
    {
        $wb = null;
        
        if (isset($exifData['EXIF']['WhiteBalance'])) {
            $wb = $exifData['EXIF']['WhiteBalance'];
        } elseif (isset($exifData['WhiteBalance'])) {
            $wb = $exifData['WhiteBalance'];
        }
        
        if ($wb !== null) {
            $modes = [
                0 => 'Auto',
                1 => 'Manual'
            ];
            
            return $modes[$wb] ?? "Unknown ($wb)";
        }
        
        return null;
    }
    
    /**
     * Extract focus mode from EXIF data
     * 
     * @param array $exifData Raw EXIF data
     * @return string|null Focus mode
     */
    private function extractFocusMode(array $exifData): ?string
    {
        // Focus mode is often in MakerNote which varies by manufacturer
        // Try common locations
        if (isset($exifData['EXIF']['FocusMode'])) {
            return $exifData['EXIF']['FocusMode'];
        }
        
        if (isset($exifData['FocusMode'])) {
            return $exifData['FocusMode'];
        }
        
        // For Nikon cameras, check UndefinedTag
        if (isset($exifData['EXIF']['UndefinedTag:0xA434'])) {
            return $exifData['EXIF']['UndefinedTag:0xA434'];
        }
        
        return null;
    }
}
