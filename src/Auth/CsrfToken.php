<?php

namespace ImageGalleryCMS\Auth;

/**
 * CSRF Token Management
 * 
 * Provides CSRF token generation and validation for form protection.
 */
class CsrfToken
{
    private const TOKEN_NAME = 'csrf_token';
    
    /**
     * Generate a new CSRF token and store it in the session
     * 
     * @return string The generated token
     */
    public static function generate(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::TOKEN_NAME] = $token;
        
        return $token;
    }
    
    /**
     * Validate a CSRF token against the stored session token
     * 
     * @param string $token The token to validate
     * @return bool True if valid, false otherwise
     */
    public static function validate(string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[self::TOKEN_NAME])) {
            return false;
        }
        
        return hash_equals($_SESSION[self::TOKEN_NAME], $token);
    }
    
    /**
     * Get the current CSRF token from the session
     * 
     * @return string|null The token or null if not set
     */
    public static function get(): ?string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return $_SESSION[self::TOKEN_NAME] ?? null;
    }
}
