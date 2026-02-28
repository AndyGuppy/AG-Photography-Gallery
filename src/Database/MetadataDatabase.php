<?php
/**
 * Metadata Database Facade
 * 
 * Provides a unified interface to all database operations for media metadata.
 * This class acts as a facade over specialized repository classes, simplifying
 * database access for the rest of the application.
 * 
 * Architecture:
 * - MediaRepository: Handles media records (images/videos)
 * - ExifRepository: Handles EXIF metadata
 * - EnrichmentRepository: Handles web enrichment data
 * - ImageQualityRepository: Handles sharpness and adjustment data
 * - AuditRepository: Handles audit logging
 * 
 * This facade pattern allows for:
 * - Simplified API for common operations
 * - Transaction management across repositories
 * - Backward compatibility with existing code
 * - Easy testing and mocking
 * 
 * @package ImageGalleryCMS\Database
 * @author Image Gallery CMS
 */

namespace ImageGalleryCMS\Database;

use PDO;
use DateTime;
use ImageGalleryCMS\Exif\ExifData;
use ImageGalleryCMS\Enrichment\EnrichmentData;
use ImageGalleryCMS\Sharpness\SharpnessResult;
use ImageGalleryCMS\Adjustment\AdjustmentParameters;
use ImageGalleryCMS\Database\Repository\MediaRepository;
use ImageGalleryCMS\Database\Repository\ExifRepository;
use ImageGalleryCMS\Database\Repository\EnrichmentRepository;
use ImageGalleryCMS\Database\Repository\ImageQualityRepository;
use ImageGalleryCMS\Database\Repository\AuditRepository;

class MetadataDatabase
{
    /**
     * @var PDO Database connection instance
     */
    private PDO $db;

    /**
     * @var MediaRepository Repository for media records
     */
    private MediaRepository $mediaRepo;

    /**
     * @var ExifRepository Repository for EXIF data
     */
    private ExifRepository $exifRepo;

    /**
     * @var EnrichmentRepository Repository for enrichment data
     */
    private EnrichmentRepository $enrichmentRepo;

    /**
     * @var ImageQualityRepository Repository for image quality data
     */
    private ImageQualityRepository $qualityRepo;

    /**
     * @var AuditRepository Repository for audit logs
     */
    private AuditRepository $auditRepo;

    /**
     * Constructor
     * 
     * Initializes all repository instances with the database connection.
     * 
     * @param PDO $db Database connection
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
        
        // Initialize repositories
        $this->mediaRepo = new MediaRepository($db);
        $this->exifRepo = new ExifRepository($db);
        $this->enrichmentRepo = new EnrichmentRepository($db);
        $this->qualityRepo = new ImageQualityRepository($db);
        $this->auditRepo = new AuditRepository($db);
    }

    // ========================================================================
    // Media Repository Methods
    // ========================================================================

    /**
     * Insert a new media record
     * 
     * @param MediaRecord $record The media record to insert
     * @return string The media ID
     */
    public function insertMedia(MediaRecord $record): string
    {
        return $this->mediaRepo->insert($record);
    }

    /**
     * Update an existing media record
     * 
     * @param string $mediaId The media ID to update
     * @param array $updates Associative array of field => value pairs
     * @return bool True on success
     */
    public function updateMedia(string $mediaId, array $updates): bool
    {
        return $this->mediaRepo->update($mediaId, $updates);
    }

    /**
     * Delete a media record and all associated metadata
     * 
     * @param string $mediaId The media ID to delete
     * @return bool True on success
     */
    public function deleteMedia(string $mediaId): bool
    {
        return $this->mediaRepo->delete($mediaId);
    }

    /**
     * Get a media record by ID
     * 
     * @param string $mediaId The media ID to retrieve
     * @return MediaRecord|null The media record, or null if not found
     */
    public function getMediaById(string $mediaId): ?MediaRecord
    {
        return $this->mediaRepo->findById($mediaId);
    }

    /**
     * Search for media records
     * 
     * @param SearchCriteria $criteria Search and pagination criteria
     * @return array Array of MediaRecord objects
     */
    public function searchMedia(SearchCriteria $criteria): array
    {
        return $this->mediaRepo->search($criteria);
    }

    // ========================================================================
    // EXIF Repository Methods
    // ========================================================================

    /**
     * Insert EXIF data for a media item
     * 
     * @param string $mediaId The media ID
     * @param ExifData $exif The EXIF data to store
     * @return bool True on success
     */
    public function insertExifData(string $mediaId, ExifData $exif): bool
    {
        return $this->exifRepo->insert($mediaId, $exif);
    }

    /**
     * Get EXIF data for a media item
     * 
     * @param string $mediaId The media ID
     * @return ExifData|null The EXIF data, or null if not found
     */
    public function getExifData(string $mediaId): ?ExifData
    {
        return $this->exifRepo->findByMediaId($mediaId);
    }

    /**
     * Update EXIF data for a media item
     * 
     * @param string $mediaId The media ID
     * @param array $updates Associative array of field => value pairs
     * @return bool True on success
     */
    public function updateExifData(string $mediaId, array $updates): bool
    {
        return $this->exifRepo->update($mediaId, $updates);
    }

    // ========================================================================
    // Enrichment Repository Methods
    // ========================================================================

    /**
     * Insert enrichment data for a media item
     * 
     * @param string $mediaId The media ID
     * @param EnrichmentData $data The enrichment data to store
     * @return bool True on success
     */
    public function insertEnrichmentData(string $mediaId, EnrichmentData $data): bool
    {
        return $this->enrichmentRepo->insert($mediaId, $data);
    }

    /**
     * Get enrichment data for a media item
     * 
     * @param string $mediaId The media ID
     * @return EnrichmentData|null The enrichment data, or null if not found
     */
    public function getEnrichmentData(string $mediaId): ?EnrichmentData
    {
        return $this->enrichmentRepo->findByMediaId($mediaId);
    }

    /**
     * Update enrichment data for a media item
     * 
     * @param string $mediaId The media ID
     * @param array $updates Associative array of field => value pairs
     * @return bool True on success
     */
    public function updateEnrichmentData(string $mediaId, array $updates): bool
    {
        return $this->enrichmentRepo->update($mediaId, $updates);
    }

    // ========================================================================
    // Image Quality Repository Methods
    // ========================================================================

    /**
     * Insert sharpness analysis data
     * 
     * @param string $mediaId The media ID
     * @param SharpnessResult $result The sharpness analysis result
     * @param bool $sharpeningApplied Whether sharpening was applied
     * @param float|null $sharpeningStrength The sharpening strength (if applied)
     * @return bool True on success
     */
    public function insertSharpnessAnalysis(
        string $mediaId, 
        SharpnessResult $result, 
        bool $sharpeningApplied = false, 
        ?float $sharpeningStrength = null
    ): bool {
        return $this->qualityRepo->insertSharpnessAnalysis(
            $mediaId, 
            $result, 
            $sharpeningApplied, 
            $sharpeningStrength
        );
    }

    /**
     * Get sharpness analysis for a media item
     * 
     * @param string $mediaId The media ID
     * @return array|null The sharpness analysis data, or null if not found
     */
    public function getSharpnessAnalysis(string $mediaId): ?array
    {
        return $this->qualityRepo->getSharpnessAnalysis($mediaId);
    }

    /**
     * Insert adjustment data
     * 
     * @param string $mediaId The media ID
     * @param AdjustmentParameters $params The adjustment parameters
     * @param bool $isAutomatic Whether this is an automatic adjustment
     * @param bool $adjustmentApplied Whether the adjustment was applied
     * @return bool True on success
     */
    public function insertAdjustmentData(
        string $mediaId, 
        AdjustmentParameters $params, 
        bool $isAutomatic = true, 
        bool $adjustmentApplied = false
    ): bool {
        return $this->qualityRepo->insertAdjustmentData(
            $mediaId, 
            $params, 
            $isAutomatic, 
            $adjustmentApplied
        );
    }

    /**
     * Update adjustment data
     * 
     * @param string $mediaId The media ID
     * @param AdjustmentParameters $params The adjustment parameters
     * @param bool $isAutomatic Whether this is an automatic adjustment
     * @return bool True on success
     */
    public function updateAdjustmentData(
        string $mediaId, 
        AdjustmentParameters $params, 
        bool $isAutomatic = false
    ): bool {
        return $this->qualityRepo->updateAdjustmentData($mediaId, $params, $isAutomatic);
    }

    /**
     * Get adjustment data for a media item
     * 
     * @param string $mediaId The media ID
     * @return array|null The adjustment data, or null if not found
     */
    public function getAdjustmentData(string $mediaId): ?array
    {
        return $this->qualityRepo->getAdjustmentData($mediaId);
    }

    // ========================================================================
    // Audit Repository Methods
    // ========================================================================

    /**
     * Log an audit entry
     * 
     * @param string $mediaId The media ID
     * @param string $action The action performed (create, update, delete)
     * @param string $field The field name that was changed
     * @param mixed $oldValue The previous value
     * @param mixed $newValue The new value
     * @return void
     */
    public function logAuditEntry(string $mediaId, string $action, string $field, $oldValue, $newValue): void
    {
        $this->auditRepo->log($mediaId, $action, $field, $oldValue, $newValue);
    }

    // ========================================================================
    // Transaction Management
    // ========================================================================

    /**
     * Begin a database transaction
     * 
     * @return bool True on success
     */
    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    /**
     * Commit the current transaction
     * 
     * @return bool True on success
     */
    public function commit(): bool
    {
        return $this->db->commit();
    }

    /**
     * Rollback the current transaction
     * 
     * @return bool True on success
     */
    public function rollback(): bool
    {
        return $this->db->rollBack();
    }
}
