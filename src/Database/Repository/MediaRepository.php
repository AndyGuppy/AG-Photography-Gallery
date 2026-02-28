<?php
/**
 * Media Repository
 * 
 * Handles all database operations related to media records (images and videos).
 * This repository provides CRUD operations for the media table and search functionality.
 * 
 * Responsibilities:
 * - Insert new media records
 * - Update existing media records
 * - Delete media records
 * - Retrieve media by ID
 * - Search media with various criteria
 * 
 * @package ImageGalleryCMS\Database\Repository
 * @author Image Gallery CMS
 */

namespace ImageGalleryCMS\Database\Repository;

use PDO;
use DateTime;
use ImageGalleryCMS\Database\MediaRecord;
use ImageGalleryCMS\Database\SearchCriteria;

class MediaRepository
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
     * Insert a new media record into the database
     * 
     * @param MediaRecord $record The media record to insert
     * @return string The media ID
     */
    public function insert(MediaRecord $record): string
    {
        $stmt = $this->db->prepare(
            "INSERT INTO media 
             (id, common_name, media_type, original_format, file_path, thumbnail_path,
              sharpened_path, adjusted_path, use_sharpened, use_adjusted, 
              upload_timestamp, file_size_bytes, width, height, duration_seconds)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $record->id,
            $record->commonName,
            $record->mediaType,
            $record->originalFormat,
            $record->filePath,
            $record->thumbnailPath,
            $record->sharpenedPath,
            $record->adjustedPath,
            $record->useSharpened ? 1 : 0,
            $record->useAdjusted ? 1 : 0,
            $record->uploadTimestamp->format('Y-m-d H:i:s'),
            $record->fileSizeBytes,
            $record->width,
            $record->height,
            $record->durationSeconds
        ]);

        return $record->id;
    }

    /**
     * Update an existing media record
     * 
     * Only specified fields will be updated. Unspecified fields remain unchanged.
     * 
     * @param string $mediaId The media ID to update
     * @param array $updates Associative array of field => value pairs to update
     * @return bool True on success, false on failure
     */
    public function update(string $mediaId, array $updates): bool
    {
        $allowedFields = [
            'common_name', 'sharpened_path', 'adjusted_path', 
            'use_sharpened', 'use_adjusted', 'width', 'height'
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
        $sql = "UPDATE media SET " . implode(', ', $setClauses) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    /**
     * Delete a media record from the database
     * 
     * Note: Foreign key constraints will cascade delete all associated metadata
     * (EXIF data, enrichment data, sharpness analysis, etc.)
     * 
     * @param string $mediaId The media ID to delete
     * @return bool True on success, false on failure
     */
    public function delete(string $mediaId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM media WHERE id = ?");
        return $stmt->execute([$mediaId]);
    }

    /**
     * Retrieve a media record by its ID
     * 
     * @param string $mediaId The media ID to retrieve
     * @return MediaRecord|null The media record, or null if not found
     */
    public function findById(string $mediaId): ?MediaRecord
    {
        $stmt = $this->db->prepare("SELECT * FROM media WHERE id = ?");
        $stmt->execute([$mediaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrateMediaRecord($row);
    }

    /**
     * Search for media records based on criteria
     * 
     * Supports filtering by:
     * - Common name (partial match)
     * - Media type (image/video)
     * - Upload date range
     * - GPS availability
     * 
     * Results are paginated and can be sorted.
     * 
     * @param SearchCriteria $criteria Search and pagination criteria
     * @return array Array of MediaRecord objects
     */
    public function search(SearchCriteria $criteria): array
    {
        $whereClauses = [];
        $params = [];

        // Build WHERE clauses based on criteria
        if ($criteria->commonName !== null) {
            $whereClauses[] = "m.common_name LIKE ?";
            $params[] = '%' . $criteria->commonName . '%';
        }

        if ($criteria->mediaType !== null) {
            $whereClauses[] = "m.media_type = ?";
            $params[] = $criteria->mediaType;
        }

        if ($criteria->uploadedAfter !== null) {
            $whereClauses[] = "m.upload_timestamp >= ?";
            $params[] = $criteria->uploadedAfter->format('Y-m-d H:i:s');
        }

        if ($criteria->uploadedBefore !== null) {
            $whereClauses[] = "m.upload_timestamp <= ?";
            $params[] = $criteria->uploadedBefore->format('Y-m-d H:i:s');
        }

        if ($criteria->hasGps !== null) {
            if ($criteria->hasGps) {
                $whereClauses[] = "EXISTS (SELECT 1 FROM exif_data e WHERE e.media_id = m.id AND e.gps_latitude IS NOT NULL)";
            } else {
                $whereClauses[] = "NOT EXISTS (SELECT 1 FROM exif_data e WHERE e.media_id = m.id AND e.gps_latitude IS NOT NULL)";
            }
        }

        $whereClause = empty($whereClauses) ? '' : 'WHERE ' . implode(' AND ', $whereClauses);
        
        // Calculate pagination offset
        $offset = ($criteria->page - 1) * $criteria->pageSize;
        
        // Build and execute query
        $sql = "SELECT m.* FROM media m 
                $whereClause 
                ORDER BY m.{$criteria->sortBy} {$criteria->sortOrder}
                LIMIT {$criteria->pageSize} OFFSET $offset";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        // Hydrate results
        $results = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $this->hydrateMediaRecord($row);
        }

        return $results;
    }

    /**
     * Get total count of media records matching criteria
     * 
     * Useful for pagination to determine total pages.
     * 
     * @param SearchCriteria $criteria Search criteria (pagination ignored)
     * @return int Total count of matching records
     */
    public function count(SearchCriteria $criteria): int
    {
        $whereClauses = [];
        $params = [];

        if ($criteria->commonName !== null) {
            $whereClauses[] = "m.common_name LIKE ?";
            $params[] = '%' . $criteria->commonName . '%';
        }

        if ($criteria->mediaType !== null) {
            $whereClauses[] = "m.media_type = ?";
            $params[] = $criteria->mediaType;
        }

        if ($criteria->uploadedAfter !== null) {
            $whereClauses[] = "m.upload_timestamp >= ?";
            $params[] = $criteria->uploadedAfter->format('Y-m-d H:i:s');
        }

        if ($criteria->uploadedBefore !== null) {
            $whereClauses[] = "m.upload_timestamp <= ?";
            $params[] = $criteria->uploadedBefore->format('Y-m-d H:i:s');
        }

        $whereClause = empty($whereClauses) ? '' : 'WHERE ' . implode(' AND ', $whereClauses);
        
        $sql = "SELECT COUNT(*) FROM media m $whereClause";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Convert database row to MediaRecord object
     * 
     * @param array $row Database row as associative array
     * @return MediaRecord Hydrated media record object
     */
    private function hydrateMediaRecord(array $row): MediaRecord
    {
        return new MediaRecord(
            $row['id'],
            $row['common_name'],
            $row['media_type'],
            $row['original_format'],
            $row['file_path'],
            $row['thumbnail_path'],
            (int)$row['file_size_bytes'],
            $row['sharpened_path'],
            $row['adjusted_path'],
            (bool)$row['use_sharpened'],
            (bool)$row['use_adjusted'],
            new DateTime($row['upload_timestamp']),
            $row['width'] ? (int)$row['width'] : null,
            $row['height'] ? (int)$row['height'] : null,
            $row['duration_seconds'] ? (float)$row['duration_seconds'] : null
        );
    }
}
