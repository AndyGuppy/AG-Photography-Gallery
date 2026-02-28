<?php

namespace ImageGalleryCMS\Auth;

/**
 * Session Middleware
 * 
 * Protects admin routes by verifying authentication status.
 * Redirects unauthenticated users to the login page.
 */
class SessionMiddleware
{
    private AuthenticationSystem $auth;
    
    public function __construct(?AuthenticationSystem $auth = null)
    {
        $this->auth = $auth ?? new AuthenticationSystem();
    }
    
    /**
     * Require authentication for the current request
     * Redirects to login page if not authenticated
     * 
     * @param string $loginUrl The URL to redirect to if not authenticated
     */
    public function requireAuth(string $loginUrl = '/admin/login.php'): void
    {
        if (!$this->auth->isAuthenticated()) {
            // Store the requested URL for redirect after login
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
            
            // Redirect to login page
            @header('Location: ' . $loginUrl);
            exit;
        }
    }
    
    /**
     * Check if user is authenticated without redirecting
     * 
     * @return bool True if authenticated, false otherwise
     */
    public function isAuthenticated(): bool
    {
        return $this->auth->isAuthenticated();
    }
    
    /**
     * Get the current authenticated username
     * 
     * @return string|null The username or null if not authenticated
     */
    public function getUsername(): ?string
    {
        if (!$this->auth->isAuthenticated()) {
            return null;
        }
        
        return $_SESSION['username'] ?? null;
    }
}
