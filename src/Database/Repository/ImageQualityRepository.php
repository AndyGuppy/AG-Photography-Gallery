<?php
/**
 * Image Quality Repository
 * 
 * Handles all database operations related to image quality analysis and adjustments.
 * This includes sharpness analysis results and image adjustment parameters
 * (contrast, brightness, saturation, gamma).
 * 
 * Responsibilities:
 * - Insert and retrieve sharpness analysis data
 * - Insert and update image adjustment data
 * - Track automatic vs manual adjustments
 * - Maintain history of quality improvements
 * 
 * @package ImageGalleryCMS\Database\Repository
 * @author Image Gallery CMS
 */

namespace ImageGalleryCMS\Database\Repository;

use PDO;
use ImageGalleryCMS\Sharpness\SharpnessResult;
use ImageGalleryCMS\Adjustment\AdjustmentParameters;

class ImageQualityRepository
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
     * Insert sharpness analysis data for a media item
     * 
     * Stores the results of sharpness analysis including the sharpness score,
     * quality rating, and whether sharpening was applied.
     * 
     * @param string $mediaId The media ID this analysis belongs to
     * @param SharpnessResult $result The sharpness analysis result
     * @param bool $sharpeningApplied Whether sharpening was applied
     * @param float|null $sharpeningStrength The strength of sharpening applied (if any)
     * @return bool True on success, false on failure
     */
    public function insertSharpnessAnalysis(
        string $mediaId, 
        SharpnessResult $result, 
        bool $sharpeningApplied = false, 
        ?float $sharpeningStrength = null
    ): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO sharpness_analysis 
             (media_id, sharpness_score, quality_rating, sharpening_applied, sharpening_strength, analyzed_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );

        return $stmt->execute([
            $mediaId,
            $result->sharpnessScore,
            $result->quality,
            $sharpeningApplied ? 1 : 0,
            $sharpeningStrength
        ]);
    }

    /**
     * Retrieve the latest sharpness analysis for a media item
     * 
     * Returns the most recent analysis if multiple analyses exist.
     * 
     * @param string $mediaId The media ID to retrieve analysis for
     * @return array|null Associative array of analysis data, or null if not found
     */
    public function getSharpnessAnalysis(string $mediaId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM sharpness_analysis 
             WHERE media_id = ? 
             ORDER BY analyzed_at DESC 
             LIMIT 1"
        );

        $stmt->execute([$mediaId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get sharpness analysis history for a media item
     * 
     * Returns all sharpness analyses for tracking quality improvements over time.
     * 
     * @param string $mediaId The media ID to retrieve history for
     * @return array Array of associative arrays with analysis data
     */
    public function getSharpnessHistory(string $mediaId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM sharpness_analysis 
             WHERE media_id = ? 
             ORDER BY analyzed_at DESC"
        );

        $stmt->execute([$mediaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Insert adjustment data for a media item
     * 
     * Stores image adjustment parameters including contrast, brightness,
     * saturation, gamma, and sharpness values.
     * 
     * @param string $mediaId The media ID this adjustment belongs to
     * @param AdjustmentParameters $params The adjustment parameters
     * @param bool $isAutomatic Whether this was an automatic adjustment
     * @param bool $adjustmentApplied Whether the adjustment was actually applied
     * @return bool True on success, false on failure
     */
    public function insertAdjustmentData(
        string $mediaId, 
        AdjustmentParameters $params, 
        bool $isAutomatic = true, 
        bool $adjustmentApplied = false
    ): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO adjustment_data 
             (media_id, contrast_value, brightness_value, saturation_value, gamma_value, 
              sharpness_value, is_automatic, adjustment_applied, adjusted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );

        return $stmt->execute([
            $mediaId,
            $params->contrast,
            $params->brightness,
            $params->saturation,
            $params->gamma,
            $params->sharpness,
            $isAutomatic ? 1 : 0,
            $adjustmentApplied ? 1 : 0
        ]);
    }

    /**
     * Update adjustment data for a media item
     * 
     * Updates existing adjustment parameters. Typically used when user
     * manually adjusts image quality settings.
     * 
     * @param string $mediaId The media ID to update adjustments for
     * @param AdjustmentParameters $params The new adjustment parameters
     * @param bool $isAutomatic Whether this is an automatic adjustment
     * @return bool True on success, false on failure
     */
    public function updateAdjustmentData(
        string $mediaId, 
        AdjustmentParameters $params, 
        bool $isAutomatic = false
    ): bool {
        $stmt = $this->db->prepare(
            "UPDATE adjustment_data 
             SET contrast_value = ?, brightness_value = ?, saturation_value = ?, 
                 gamma_value = ?, sharpness_value = ?, is_automatic = ?, 
                 adjustment_applied = 1, adjusted_at = NOW()
             WHERE media_id = ?"
        );

        return $stmt->execute([
            $params->contrast,
            $params->brightness,
            $params->saturation,
            $params->gamma,
            $params->sharpness,
            $isAutomatic ? 1 : 0,
            $mediaId
        ]);
    }

    /**
     * Retrieve the latest adjustment data for a media item
     * 
     * Returns the most recent adjustment if multiple adjustments exist.
     * 
     * @param string $mediaId The media ID to retrieve adjustments for
     * @return array|null Associative array of adjustment data, or null if not found
     */
    public function getAdjustmentData(string $mediaId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM adjustment_data 
             WHERE media_id = ? 
             ORDER BY adjusted_at DESC 
             LIMIT 1"
        );

        $stmt->execute([$mediaId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get adjustment history for a media item
     * 
     * Returns all adjustments for tracking quality improvements over time.
     * Useful for showing before/after comparisons.
     * 
     * @param string $mediaId The media ID to retrieve history for
     * @return array Array of associative arrays with adjustment data
     */
    public function getAdjustmentHistory(string $mediaId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM adjustment_data 
             WHERE media_id = ? 
             ORDER BY adjusted_at DESC"
        );

        $stmt->execute([$mediaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get statistics on image quality improvements
     * 
     * Returns aggregate statistics on sharpness and adjustments across all media.
     * Useful for reporting and analytics.
     * 
     * @return array Associative array with statistics
     */
    public function getQualityStatistics(): array
    {
        $stmt = $this->db->query(
            "SELECT 
                COUNT(DISTINCT sa.media_id) as total_analyzed,
                AVG(sa.sharpness_score) as avg_sharpness,
                SUM(CASE WHEN sa.sharpening_applied = 1 THEN 1 ELSE 0 END) as sharpened_count,
                COUNT(DISTINCT ad.media_id) as total_adjusted,
                SUM(CASE WHEN ad.is_automatic = 1 THEN 1 ELSE 0 END) as auto_adjusted_count,
                SUM(CASE WHEN ad.is_automatic = 0 THEN 1 ELSE 0 END) as manual_adjusted_count
             FROM sharpness_analysis sa
             LEFT JOIN adjustment_data ad ON sa.media_id = ad.media_id"
        );

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
