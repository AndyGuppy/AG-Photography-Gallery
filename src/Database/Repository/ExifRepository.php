<?php
/**
 * EXIF Repository
 * 
 * Handles all database operations related to EXIF metadata.
 * EXIF data includes camera information, exposure settings, GPS coordinates,
 * and other technical metadata extracted from image files.
 * 
 * Responsibilities:
 * - Insert EXIF data for media items
 * - Retrieve EXIF data by media ID
 * - Update EXIF data fields
 * - Handle GPS coordinate storage and retrieval
 * 
 * @package ImageGalleryCMS\Database\Repository
 * @author Image Gallery CMS
 */

namespace ImageGalleryCMS\Database\Repository;

use PDO;
use DateTime;
use ImageGalleryCMS\Exif\ExifData;
use ImageGalleryCMS\Exif\GpsCoordinates;

class ExifRepository
{
    /**
     * @var PDO Database connection instance
     */
    private PDO $db;

    /**
     * Constructor
     * 
     * @param PDO $db Database connection
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Insert EXIF data for a media item
     * 
     * Stores all extracted EXIF metadata including camera information,
     * exposure settings, GPS coordinates, and raw EXIF data as JSON.
     * 
     * @param string $mediaId The media ID this EXIF data belongs to
     * @param ExifData $exif The EXIF data object to store
     * @return bool True on success, false on failure
     */
    public function insert(string $mediaId, ExifData $exif): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO exif_data 
             (media_id, camera_make, camera_model, software, exposure_time, f_number, 
              exposure_program, iso, focal_length, focal_length_35mm, digital_zoom_ratio,
              exposure_mode, white_balance, focus_mode, date_taken, gps_latitude, 
              gps_longitude, gps_altitude, raw_exif_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        return $stmt->execute([
            $mediaId,
            $exif->cameraMake,
            $exif->cameraModel,
            $exif->software,
            $exif->exposureTime,
            $exif->fNumber,
            $exif->exposureProgram,
            $exif->iso,
            $exif->focalLength,
            $exif->focalLength35mm,
            $exif->digitalZoomRatio,
            $exif->exposureMode,
            $exif->whiteBalance,
            $exif->focusMode,
            $exif->dateTaken ? $exif->dateTaken->format('Y-m-d H:i:s') : null,
            $exif->gps ? $exif->gps->latitude : null,
            $exif->gps ? $exif->gps->longitude : null,
            $exif->gps ? $exif->gps->altitude : null,
            json_encode($exif->rawData)
        ]);
    }

    /**
     * Retrieve EXIF data for a media item
     * 
     * @param string $mediaId The media ID to retrieve EXIF data for
     * @return ExifData|null The EXIF data object, or null if not found
     */
    public function findByMediaId(string $mediaId): ?ExifData
    {
        $stmt = $this->db->prepare("SELECT * FROM exif_data WHERE media_id = ?");
        $stmt->execute([$mediaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrateExifData($row);
    }

    /**
     * Update EXIF data for a media item
     * 
     * Allows updating specific EXIF fields. Only specified fields will be updated.
     * GPS coordinates cannot be updated through this method.
     * 
     * @param string $mediaId The media ID to update EXIF data for
     * @param array $updates Associative array of field => value pairs to update
     * @return bool True on success, false on failure
     */
    public function update(string $mediaId, array $updates): bool
    {
        $allowedFields = [
            'camera_make', 'camera_model', 'software', 'exposure_time', 'f_number', 
            'exposure_program', 'iso', 'focal_length', 'focal_length_35mm', 
            'digital_zoom_ratio', 'exposure_mode', 'white_balance', 'focus_mode', 'date_taken'
        ];

        $setClauses = [];
        $values = [];

        foreach ($updates as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $setClauses[] = "$field = ?";
                $values[] = $value;
            }
        }

        if (empty($setClauses)) {
            return false;
        }

        $values[] = $mediaId;
        $sql = "UPDATE exif_data SET " . implode(', ', $setClauses) . " WHERE media_id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    /**
     * Find all media items with GPS coordinates
     * 
     * Useful for map visualization features.
     * 
     * @return array Array of associative arrays with media_id, latitude, longitude
     */
    public function findAllWithGps(): array
    {
        $stmt = $this->db->query(
            "SELECT media_id, gps_latitude, gps_longitude, gps_altitude 
             FROM exif_data 
             WHERE gps_latitude IS NOT NULL AND gps_longitude IS NOT NULL"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find media items with GPS coordinates within bounds
     * 
     * Useful for filtering map markers to a specific geographic region.
     * 
     * @param float $minLat Minimum latitude
     * @param float $maxLat Maximum latitude
     * @param float $minLon Minimum longitude
     * @param float $maxLon Maximum longitude
     * @return array Array of associative arrays with media_id, latitude, longitude
     */
    public function findWithinBounds(float $minLat, float $maxLat, float $minLon, float $maxLon): array
    {
        $stmt = $this->db->prepare(
            "SELECT media_id, gps_latitude, gps_longitude, gps_altitude 
             FROM exif_data 
             WHERE gps_latitude BETWEEN ? AND ? 
             AND gps_longitude BETWEEN ? AND ?"
        );

        $stmt->execute([$minLat, $maxLat, $minLon, $maxLon]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Convert database row to ExifData object
     * 
     * @param array $row Database row as associative array
     * @return ExifData Hydrated EXIF data object
     */
    private function hydrateExifData(array $row): ExifData
    {
        // Reconstruct GPS coordinates if available
        $gps = null;
        if ($row['gps_latitude'] !== null && $row['gps_longitude'] !== null) {
            $gps = new GpsCoordinates(
                (float)$row['gps_latitude'],
                (float)$row['gps_longitude'],
                $row['gps_altitude'] ? (float)$row['gps_altitude'] : null
            );
        }

        return new ExifData(
            $row['camera_make'],
            $row['camera_model'],
            $row['exposure_time'],
            $row['f_number'],
            $row['iso'] ? (int)$row['iso'] : null,
            $row['focal_length'],
            $row['date_taken'] ? new DateTime($row['date_taken']) : null,
            $gps,
            json_decode($row['raw_exif_json'], true) ?? [],
            $row['software'] ?? null,
            $row['exposure_program'] ?? null,
            $row['focal_length_35mm'] ?? null,
            $row['digital_zoom_ratio'] ?? null,
            $row['exposure_mode'] ?? null,
            $row['white_balance'] ?? null,
            $row['focus_mode'] ?? null
        );
    }
}
