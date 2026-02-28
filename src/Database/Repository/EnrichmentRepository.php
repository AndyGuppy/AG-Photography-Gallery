<?php
/**
 * Enrichment Repository
 * 
 * Handles all database operations related to web enrichment data.
 * Enrichment data includes descriptions, location information, historical facts,
 * and other contextual information retrieved from web sources.
 * 
 * Responsibilities:
 * - Insert enrichment data for media items
 * - Retrieve enrichment data by media ID
 * - Update enrichment data fields
 * - Manage enrichment cache
 * 
 * @package ImageGalleryCMS\Database\Repository
 * @author Image Gallery CMS
 */

namespace ImageGalleryCMS\Database\Repository;

use PDO;
use DateTime;
use ImageGalleryCMS\Enrichment\EnrichmentData;

class EnrichmentRepository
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
     * Insert enrichment data for a media item
     * 
     * Stores web-sourced information including descriptions, location data,
     * historical information, and related facts.
     * 
     * @param string $mediaId The media ID this enrichment data belongs to
     * @param EnrichmentData $data The enrichment data object to store
     * @return bool True on success, false on failure
     */
    public function insert(string $mediaId, EnrichmentData $data): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO enrichment_data 
             (media_id, description, latin_name, uk_distribution, similar_species, 
              sexual_differences, breeding_season, habitat, location, historical_info, related_facts, 
              source_url, fetched_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        return $stmt->execute([
            $mediaId,
            $data->description,
            $data->latinName,
            $data->ukDistribution,
            $data->similarSpecies,
            $data->sexualDifferences,
            $data->breedingSeason,
            $data->habitat,
            $data->location,
            $data->historicalInfo,
            json_encode($data->relatedFacts),
            $data->sourceUrl,
            $data->fetchedAt->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Retrieve enrichment data for a media item
     * 
     * @param string $mediaId The media ID to retrieve enrichment data for
     * @return EnrichmentData|null The enrichment data object, or null if not found
     */
    public function findByMediaId(string $mediaId): ?EnrichmentData
    {
        $stmt = $this->db->prepare("SELECT * FROM enrichment_data WHERE media_id = ?");
        $stmt->execute([$mediaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrateEnrichmentData($row);
    }

    /**
     * Update enrichment data for a media item
     * 
     * Allows updating specific enrichment fields. Only specified fields will be updated.
     * 
     * @param string $mediaId The media ID to update enrichment data for
     * @param array $updates Associative array of field => value pairs to update
     * @return bool True on success, false on failure
     */
    public function update(string $mediaId, array $updates): bool
    {
        $allowedFields = [
            'description', 'latin_name', 'uk_distribution', 'similar_species',
            'sexual_differences', 'breeding_season', 'habitat', 'location', 'historical_info'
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
        $sql = "UPDATE enrichment_data SET " . implode(', ', $setClauses) . " WHERE media_id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($values);
    }

    /**
     * Get cached enrichment data by common name
     * 
     * Retrieves previously fetched enrichment data from cache to avoid
     * redundant API calls.
     * 
     * @param string $commonName The common name to look up in cache
     * @return array|null Cached data as array, or null if not found or expired
     */
    public function getCachedData(string $commonName): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT cached_data, expires_at 
             FROM enrichment_cache 
             WHERE common_name = ? AND (expires_at IS NULL OR expires_at > NOW())"
        );

        $stmt->execute([$commonName]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return json_decode($row['cached_data'], true);
    }

    /**
     * Store enrichment data in cache
     * 
     * Caches enrichment data to reduce API calls. Data expires after specified duration.
     * 
     * @param string $commonName The common name to cache data for
     * @param array $data The data to cache
     * @param int $ttlDays Time-to-live in days (default: 30)
     * @return bool True on success, false on failure
     */
    public function cacheData(string $commonName, array $data, int $ttlDays = 30): bool
    {
        $expiresAt = (new DateTime())->modify("+{$ttlDays} days");

        $stmt = $this->db->prepare(
            "INSERT INTO enrichment_cache (common_name, cached_data, cached_at, expires_at)
             VALUES (?, ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE 
             cached_data = VALUES(cached_data),
             cached_at = NOW(),
             expires_at = VALUES(expires_at)"
        );

        return $stmt->execute([
            $commonName,
            json_encode($data),
            $expiresAt->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Clear expired cache entries
     * 
     * Removes enrichment cache entries that have passed their expiration date.
     * Should be run periodically as a maintenance task.
     * 
     * @return int Number of entries deleted
     */
    public function clearExpiredCache(): int
    {
        $stmt = $this->db->prepare(
            "DELETE FROM enrichment_cache WHERE expires_at IS NOT NULL AND expires_at < NOW()"
        );

        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Convert database row to EnrichmentData object
     * 
     * @param array $row Database row as associative array
     * @return EnrichmentData Hydrated enrichment data object
     */
    private function hydrateEnrichmentData(array $row): EnrichmentData
    {
        return new EnrichmentData(
            $row['description'],
            $row['location'],
            $row['historical_info'],
            json_decode($row['related_facts'], true) ?? [],
            $row['source_url'],
            new DateTime($row['fetched_at']),
            $row['latin_name'] ?? null,
            $row['uk_distribution'] ?? null,
            $row['similar_species'] ?? null,
            $row['sexual_differences'] ?? null,
            $row['breeding_season'] ?? null,
            $row['habitat'] ?? null
        );
    }
}
