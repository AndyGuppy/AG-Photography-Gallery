<?php
/**
 * Audit Repository
 * 
 * Handles all database operations related to audit logging.
 * Maintains a complete audit trail of all changes made to media metadata,
 * providing accountability and change tracking.
 * 
 * Responsibilities:
 * - Log all create, update, and delete operations
 * - Retrieve audit history for specific media items
 * - Query audit logs by date range or action type
 * - Provide audit trail for compliance and debugging
 * 
 * @package ImageGalleryCMS\Database\Repository
 * @author Image Gallery CMS
 */

namespace ImageGalleryCMS\Database\Repository;

use PDO;
use DateTime;

class AuditRepository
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
     * Log an audit entry
     * 
     * Records a change to media metadata including the action performed,
     * field changed, and old/new values.
     * 
     * @param string $mediaId The media ID the change applies to
     * @param string $action The action performed (create, update, delete)
     * @param string $field The field name that was changed
     * @param mixed $oldValue The previous value
     * @param mixed $newValue The new value
     * @return bool True on success, false on failure
     */
    public function log(string $mediaId, string $action, string $field, $oldValue, $newValue): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO audit_log 
             (media_id, action, field_name, old_value, new_value, changed_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );

        // Convert arrays and objects to JSON for storage
        $oldValueStr = is_array($oldValue) || is_object($oldValue) 
            ? json_encode($oldValue) 
            : (string)$oldValue;
            
        $newValueStr = is_array($newValue) || is_object($newValue) 
            ? json_encode($newValue) 
            : (string)$newValue;

        return $stmt->execute([
            $mediaId,
            $action,
            $field,
            $oldValueStr,
            $newValueStr
        ]);
    }

    /**
     * Get audit history for a specific media item
     * 
     * Returns all audit log entries for a media item, ordered by most recent first.
     * 
     * @param string $mediaId The media ID to retrieve audit history for
     * @param int|null $limit Maximum number of entries to return (null for all)
     * @return array Array of associative arrays with audit log data
     */
    public function getHistoryForMedia(string $mediaId, ?int $limit = null): array
    {
        $sql = "SELECT * FROM audit_log 
                WHERE media_id = ? 
                ORDER BY changed_at DESC";
        
        if ($limit !== null) {
            $sql .= " LIMIT " . (int)$limit;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$mediaId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get recent audit entries across all media
     * 
     * Returns the most recent audit log entries for monitoring and review.
     * 
     * @param int $limit Maximum number of entries to return
     * @return array Array of associative arrays with audit log data
     */
    public function getRecentEntries(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            "SELECT al.*, m.common_name 
             FROM audit_log al
             LEFT JOIN media m ON al.media_id = m.id
             ORDER BY al.changed_at DESC 
             LIMIT ?"
        );

        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get audit entries by action type
     * 
     * Filters audit log by specific action (create, update, delete).
     * 
     * @param string $action The action type to filter by
     * @param int $limit Maximum number of entries to return
     * @return array Array of associative arrays with audit log data
     */
    public function getByAction(string $action, int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            "SELECT al.*, m.common_name 
             FROM audit_log al
             LEFT JOIN media m ON al.media_id = m.id
             WHERE al.action = ?
             ORDER BY al.changed_at DESC 
             LIMIT ?"
        );

        $stmt->execute([$action, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get audit entries within a date range
     * 
     * Retrieves audit log entries between two dates for reporting and analysis.
     * 
     * @param DateTime $startDate Start of date range
     * @param DateTime $endDate End of date range
     * @return array Array of associative arrays with audit log data
     */
    public function getByDateRange(DateTime $startDate, DateTime $endDate): array
    {
        $stmt = $this->db->prepare(
            "SELECT al.*, m.common_name 
             FROM audit_log al
             LEFT JOIN media m ON al.media_id = m.id
             WHERE al.changed_at BETWEEN ? AND ?
             ORDER BY al.changed_at DESC"
        );

        $stmt->execute([
            $startDate->format('Y-m-d H:i:s'),
            $endDate->format('Y-m-d H:i:s')
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get audit statistics
     * 
     * Returns aggregate statistics on audit log entries for reporting.
     * 
     * @return array Associative array with statistics
     */
    public function getStatistics(): array
    {
        $stmt = $this->db->query(
            "SELECT 
                COUNT(*) as total_entries,
                COUNT(DISTINCT media_id) as unique_media,
                SUM(CASE WHEN action = 'create' THEN 1 ELSE 0 END) as create_count,
                SUM(CASE WHEN action = 'update' THEN 1 ELSE 0 END) as update_count,
                SUM(CASE WHEN action = 'delete' THEN 1 ELSE 0 END) as delete_count,
                MIN(changed_at) as first_entry,
                MAX(changed_at) as last_entry
             FROM audit_log"
        );

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Clean up old audit entries
     * 
     * Removes audit log entries older than specified days.
     * Should be run periodically as a maintenance task.
     * 
     * @param int $daysToKeep Number of days of history to retain
     * @return int Number of entries deleted
     */
    public function cleanupOldEntries(int $daysToKeep = 365): int
    {
        $cutoffDate = (new DateTime())->modify("-{$daysToKeep} days");

        $stmt = $this->db->prepare(
            "DELETE FROM audit_log WHERE changed_at < ?"
        );

        $stmt->execute([$cutoffDate->format('Y-m-d H:i:s')]);
        return $stmt->rowCount();
    }
}
