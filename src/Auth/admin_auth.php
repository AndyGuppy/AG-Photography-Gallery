<?php
/**
 * Admin Authentication Helper
 * 
 * Include this file at the top of any admin page to require authentication.
 * Automatically redirects to login page if not authenticated.
 */

use ImageGalleryCMS\Auth\SessionMiddleware;
use ImageGalleryCMS\Auth\SecurityMiddleware;

// Apply security headers to all admin pages
SecurityMiddleware::applySecurityHeaders();

/**
 * Require authentication for the current page
 */
function requireAuth() {
    $middleware = new SessionMiddleware();
    $middleware->requireAuth('/admin/login.php');
    return $middleware->getUsername();
}

// Auto-execute if not called as function
if (!function_exists('requireAuth')) {
    $middleware = new SessionMiddleware();
    $middleware->requireAuth('/admin/login.php');
    $adminUsername = $middleware->getUsername();
}
