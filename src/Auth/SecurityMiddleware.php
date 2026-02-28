<?php

namespace ImageGalleryCMS\Auth;

/**
 * Security Middleware
 * 
 * Provides security hardening features including rate limiting and security headers.
 */
class SecurityMiddleware
{
    private const RATE_LIMIT_ATTEMPTS = 5;
    private const RATE_LIMIT_WINDOW = 900; // 15 minutes in seconds
    
    /**
     * Apply security headers to the response
     */
    public static function applySecurityHeaders(): void
    {
        // Prevent clickjacking
        @header('X-Frame-Options: DENY');
        
        // Prevent MIME type sniffing
        @header('X-Content-Type-Options: nosniff');
        
        // Enable XSS protection
        @header('X-XSS-Protection: 1; mode=block');
        
        // Referrer policy
        @header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Content Security Policy
        @header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://unpkg.com; style-src 'self' 'unsafe-inline' https://unpkg.com; img-src 'self' data: https:; font-src 'self' data:;");
        
        // Strict Transport Security (HTTPS only)
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            @header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
    
    /**
     * Check rate limit for login attempts
     * 
     * @param string $identifier User identifier (username or IP)
     * @return bool True if within rate limit, false if exceeded
     */
    public static function checkRateLimit(string $identifier): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $key = 'rate_limit_' . md5($identifier);
        $now = time();
        
        // Initialize or get existing attempts
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'attempts' => 0,
                'first_attempt' => $now
            ];
        }
        
        $data = $_SESSION[$key];
        
        // Reset if window has passed
        if ($now - $data['first_attempt'] > self::RATE_LIMIT_WINDOW) {
            $_SESSION[$key] = [
                'attempts' => 0,
                'first_attempt' => $now
            ];
            return true;
        }
        
        // Check if limit exceeded
        if ($data['attempts'] >= self::RATE_LIMIT_ATTEMPTS) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Record a failed login attempt
     * 
     * @param string $identifier User identifier (username or IP)
     */
    public static function recordFailedAttempt(string $identifier): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $key = 'rate_limit_' . md5($identifier);
        $now = time();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'attempts' => 1,
                'first_attempt' => $now
            ];
        } else {
            $_SESSION[$key]['attempts']++;
        }
    }
    
    /**
     * Reset rate limit for an identifier
     * 
     * @param string $identifier User identifier (username or IP)
     */
    public static function resetRateLimit(string $identifier): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $key = 'rate_limit_' . md5($identifier);
        unset($_SESSION[$key]);
    }
    
    /**
     * Sanitize file path to prevent directory traversal
     * 
     * @param string $path The file path to sanitize
     * @param string $baseDir The base directory to restrict to
     * @return string|null Sanitized path or null if invalid
     */
    public static function sanitizeFilePath(string $path, string $baseDir): ?string
    {
        // Remove any null bytes
        $path = str_replace("\0", '', $path);
        
        // Resolve the real path
        $realPath = realpath($baseDir . DIRECTORY_SEPARATOR . $path);
        $realBaseDir = realpath($baseDir);
        
        // Check if path is within base directory
        if ($realPath === false || $realBaseDir === false) {
            return null;
        }
        
        if (strpos($realPath, $realBaseDir) !== 0) {
            return null;
        }
        
        return $realPath;
    }
    
    /**
     * Get client IP address
     * 
     * @return string
     */
    public static function getClientIp(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
    }
}
