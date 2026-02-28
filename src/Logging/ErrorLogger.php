<?php

namespace ImageGalleryCMS\Logging;

use DateTime;

/**
 * Centralized error logging system
 */
class ErrorLogger
{
    private string $logDir;
    private string $logFile;

    public function __construct(string $logDir = null)
    {
        $this->logDir = $logDir ?? dirname(__DIR__, 2) . '/logs';
        $this->logFile = $this->logDir . '/error.log';
        
        // Ensure log directory exists
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0755, true);
        }
    }

    /**
     * Log an error with timestamp, component, and details
     */
    public function logError(string $component, string $message, array $context = []): void
    {
        $timestamp = (new DateTime())->format('Y-m-d H:i:s');
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $logEntry = [
            'timestamp' => $timestamp,
            'component' => $component,
            'message' => $message,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'context' => $context
        ];
        
        $logLine = json_encode($logEntry) . PHP_EOL;
        
        // Write to log file
        file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
        
        // Also log to PHP error log
        error_log("[{$component}] {$message}");
    }

    /**
     * Log authentication attempt
     */
    public function logAuthAttempt(string $username, bool $success, string $ipAddress = null): void
    {
        $ipAddress = $ipAddress ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $status = $success ? 'SUCCESS' : 'FAILED';
        
        $this->logError('Authentication', "Login attempt for user '{$username}': {$status}", [
            'username' => $username,
            'success' => $success,
            'ip_address' => $ipAddress
        ]);
    }

    /**
     * Log file system operation
     */
    public function logFileOperation(string $operation, string $path, bool $success, string $error = null): void
    {
        $this->logError('FileSystem', "File operation '{$operation}' on '{$path}': " . ($success ? 'SUCCESS' : 'FAILED'), [
            'operation' => $operation,
            'path' => $path,
            'success' => $success,
            'error' => $error
        ]);
    }

    /**
     * Log database operation
     */
    public function logDatabaseOperation(string $operation, string $table, bool $success, string $error = null): void
    {
        $this->logError('Database', "Database operation '{$operation}' on table '{$table}': " . ($success ? 'SUCCESS' : 'FAILED'), [
            'operation' => $operation,
            'table' => $table,
            'success' => $success,
            'error' => $error
        ]);
    }

    /**
     * Log upload operation
     */
    public function logUpload(string $filename, bool $success, string $error = null): void
    {
        $this->logError('Upload', "File upload '{$filename}': " . ($success ? 'SUCCESS' : 'FAILED'), [
            'filename' => $filename,
            'success' => $success,
            'error' => $error
        ]);
    }

    /**
     * Log web enrichment operation
     */
    public function logEnrichment(string $commonName, bool $success, string $error = null): void
    {
        $this->logError('Enrichment', "Web enrichment for '{$commonName}': " . ($success ? 'SUCCESS' : 'FAILED'), [
            'common_name' => $commonName,
            'success' => $success,
            'error' => $error
        ]);
    }

    /**
     * Get recent log entries
     */
    public function getRecentLogs(int $limit = 100): array
    {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $lines = array_slice($lines, -$limit);
        
        $logs = [];
        foreach ($lines as $line) {
            $entry = json_decode($line, true);
            if ($entry) {
                $logs[] = $entry;
            }
        }
        
        return array_reverse($logs);
    }

    /**
     * Clear old log entries (older than specified days)
     */
    public function clearOldLogs(int $days = 30): void
    {
        if (!file_exists($this->logFile)) {
            return;
        }
        
        $cutoffDate = (new DateTime())->modify("-{$days} days");
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $newLines = [];
        
        foreach ($lines as $line) {
            $entry = json_decode($line, true);
            if ($entry && isset($entry['timestamp'])) {
                $entryDate = new DateTime($entry['timestamp']);
                if ($entryDate > $cutoffDate) {
                    $newLines[] = $line;
                }
            }
        }
        
        file_put_contents($this->logFile, implode(PHP_EOL, $newLines) . PHP_EOL);
    }
}
