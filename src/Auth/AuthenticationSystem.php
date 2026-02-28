<?php

namespace ImageGalleryCMS\Auth;

use ImageGalleryCMS\Database\Connection;
use PDO;

/**
 * Authentication System
 * 
 * Manages single administrator authentication and session security.
 * Implements secure password hashing, session management, and timeout enforcement.
 */
class AuthenticationSystem
{
    private PDO $db;
    private const SESSION_TIMEOUT = 1800; // 30 minutes in seconds
    private const BCRYPT_COST = 12;
    
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::getInstance();
        $this->initializeSession();
    }
    
    /**
     * Initialize session with secure settings
     */
    private function initializeSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.use_strict_mode', '1');
            
            // Set secure flag if using HTTPS
            if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
                ini_set('session.cookie_secure', '1');
            }
            
            session_start();
        }
    }
    
    /**
     * Attempt to log in with username and password
     * 
     * @param string $username The username
     * @param string $password The password
     * @return bool True if login successful, false otherwise
     */
    public function login(string $username, string $password): bool
    {
        // Log the authentication attempt
        $this->logAuthenticationAttempt($username, false);
        
        // Retrieve admin user from database
        $stmt = $this->db->prepare(
            'SELECT id, username, password_hash FROM admin_user WHERE username = :username LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        // Verify password using bcrypt
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }
        
        // Create session for authenticated user
        $this->createSession($username);
        
        // Log successful authentication
        $this->logAuthenticationAttempt($username, true);
        
        return true;
    }
    
    /**
     * Log out the current user
     */
    public function logout(): void
    {
        $this->destroySession();
    }
    
    /**
     * Check if user is currently authenticated
     * 
     * @return bool True if authenticated, false otherwise
     */
    public function isAuthenticated(): bool
    {
        return $this->validateSession();
    }
    
    /**
     * Validate the current session
     * 
     * @return bool True if session is valid, false otherwise
     */
    public function validateSession(): bool
    {
        // Check if session variables exist
        if (!isset($_SESSION['authenticated']) || !isset($_SESSION['username'])) {
            return false;
        }
        
        // Check if session is marked as authenticated
        if ($_SESSION['authenticated'] !== true) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity'])) {
            $inactiveTime = time() - $_SESSION['last_activity'];
            
            if ($inactiveTime > self::SESSION_TIMEOUT) {
                // Session has timed out
                $this->destroySession();
                return false;
            }
        }
        
        // Update last activity timestamp
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * Change the password for the current user
     * 
     * @param string $currentPassword The current password
     * @param string $newPassword The new password
     * @return bool True if password changed successfully, false otherwise
     */
    public function changePassword(string $currentPassword, string $newPassword): bool
    {
        // Verify user is authenticated
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        $username = $_SESSION['username'];
        
        // Retrieve current user
        $stmt = $this->db->prepare(
            'SELECT id, password_hash FROM admin_user WHERE username = :username LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        // Verify current password
        if (!password_verify($currentPassword, $user['password_hash'])) {
            return false;
        }
        
        // Hash new password with bcrypt cost factor 12
        $newPasswordHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => self::BCRYPT_COST]);
        
        // Update password in database
        $stmt = $this->db->prepare(
            'UPDATE admin_user SET password_hash = :password_hash, last_password_change = NOW() WHERE id = :id'
        );
        
        return $stmt->execute([
            'password_hash' => $newPasswordHash,
            'id' => $user['id']
        ]);
    }
    
    /**
     * Create a secure session for the authenticated user
     * 
     * @param string $username The username
     */
    public function createSession(string $username): void
    {
        // Regenerate session ID to prevent session fixation attacks
        session_regenerate_id(true);
        
        // Set session variables
        $_SESSION['authenticated'] = true;
        $_SESSION['username'] = $username;
        $_SESSION['last_activity'] = time();
        $_SESSION['created_at'] = time();
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        // Store session in database
        $this->storeSessionInDatabase($username);
    }
    
    /**
     * Destroy the current session
     */
    public function destroySession(): void
    {
        // Remove session from database
        if (isset($_SESSION['username'])) {
            $this->removeSessionFromDatabase(session_id());
        }
        
        // Clear all session variables
        $_SESSION = [];
        
        // Destroy the session cookie
        if (isset($_COOKIE[session_name()])) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        // Destroy the session
        session_destroy();
    }
    
    /**
     * Store session information in database
     * 
     * @param string $username The username
     */
    private function storeSessionInDatabase(string $username): void
    {
        // Get user ID
        $stmt = $this->db->prepare('SELECT id FROM admin_user WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return;
        }
        
        // Insert or update session record
        $stmt = $this->db->prepare(
            'INSERT INTO sessions (id, user_id, created_at, last_activity, ip_address, user_agent) 
             VALUES (:id, :user_id, NOW(), NOW(), :ip_address, :user_agent)
             ON DUPLICATE KEY UPDATE last_activity = NOW()'
        );
        
        $stmt->execute([
            'id' => session_id(),
            'user_id' => $user['id'],
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
    
    /**
     * Remove session from database
     * 
     * @param string $sessionId The session ID
     */
    private function removeSessionFromDatabase(string $sessionId): void
    {
        $stmt = $this->db->prepare('DELETE FROM sessions WHERE id = :id');
        $stmt->execute(['id' => $sessionId]);
    }
    
    /**
     * Log authentication attempt
     * 
     * @param string $username The username
     * @param bool $success Whether the attempt was successful
     */
    private function logAuthenticationAttempt(string $username, bool $success): void
    {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $logMessage = sprintf(
            '[%s] Authentication %s for user "%s" from IP %s (User-Agent: %s)',
            date('Y-m-d H:i:s'),
            $success ? 'SUCCESS' : 'FAILED',
            $username,
            $ipAddress,
            $userAgent
        );
        
        error_log($logMessage);
    }
    
    /**
     * Hash a password using bcrypt with cost factor 12
     * 
     * @param string $password The password to hash
     * @return string The hashed password
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => self::BCRYPT_COST]);
    }
}
