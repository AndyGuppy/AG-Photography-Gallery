# Admin Login Documentation

## Overview

The Image Gallery CMS implements a secure single-administrator authentication system with session management, CSRF protection, and a dark-themed login interface.

## Features

- Single administrator authentication
- Secure password hashing with bcrypt (cost factor 12)
- Session management with 30-minute timeout
- CSRF token protection on all forms
- Session middleware for protecting admin routes
- Automatic redirect to requested page after login
- Dark theme with pastel color accents
- Comprehensive authentication logging

## Default Credentials

**Username:** `admin`  
**Password:** `admin123`

**⚠️ IMPORTANT:** Change the default password immediately after first login!

## File Structure

```
public/admin/
├── login.php       # Login page with CSRF protection
├── logout.php      # Logout handler
└── index.php       # Admin dashboard (protected)

src/Auth/
├── AuthenticationSystem.php  # Core authentication logic
├── SessionMiddleware.php     # Route protection middleware
├── CsrfToken.php            # CSRF token management
└── admin_auth.php           # Helper for protecting pages
```

## Usage

### Protecting Admin Pages

To protect any admin page, include the session middleware at the top:

```php
<?php
require_once __DIR__ . '/../../config/bootstrap.php';

use ImageGalleryCMS\Auth\SessionMiddleware;

$middleware = new SessionMiddleware();
$middleware->requireAuth('/admin/login.php');

// Your page content here
?>
```

Or use the helper file:

```php
<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

// $adminUsername is now available
// User is guaranteed to be authenticated
?>
```

### CSRF Protection

All forms should include CSRF token protection:

```php
<?php
use ImageGalleryCMS\Auth\CsrfToken;

$csrfToken = CsrfToken::generate();
?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <!-- form fields -->
</form>
```

Validate the token on form submission:

```php
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!CsrfToken::validate($csrfToken)) {
        die('Invalid CSRF token');
    }
    
    // Process form
}
?>
```

## Security Features

### Password Hashing
- Uses bcrypt with cost factor 12
- Passwords are never stored in plain text
- Automatic rehashing if cost factor changes

### Session Security
- HTTP-only cookies (prevents XSS attacks)
- SameSite=Strict (prevents CSRF attacks)
- Secure flag when using HTTPS
- Session ID regeneration on login
- 30-minute inactivity timeout

### CSRF Protection
- Unique token per session
- Token validation on all POST requests
- Timing-safe comparison (prevents timing attacks)

### Authentication Logging
- All login attempts logged with IP address
- Failed attempts logged for security monitoring
- User agent tracking for session management

## Session Management

### Session Timeout
Sessions expire after 30 minutes of inactivity. Users must re-authenticate after timeout.

### Session Storage
Session data is stored in both:
1. PHP session files (server-side)
2. Database `sessions` table (for tracking and cleanup)

### Logout
Logout performs complete cleanup:
- Destroys PHP session
- Removes session cookie
- Deletes session from database
- Redirects to login page

## API Reference

### AuthenticationSystem

```php
// Login
$auth = new AuthenticationSystem();
$success = $auth->login('admin', 'password');

// Check authentication
$isAuth = $auth->isAuthenticated();

// Logout
$auth->logout();

// Change password
$success = $auth->changePassword('oldPassword', 'newPassword');
```

### SessionMiddleware

```php
// Require authentication (redirects if not authenticated)
$middleware = new SessionMiddleware();
$middleware->requireAuth('/admin/login.php');

// Check authentication without redirect
$isAuth = $middleware->isAuthenticated();

// Get current username
$username = $middleware->getUsername();
```

### CsrfToken

```php
// Generate token
$token = CsrfToken::generate();

// Validate token
$isValid = CsrfToken::validate($token);

// Get current token
$token = CsrfToken::get();
```

## Troubleshooting

### "Invalid CSRF token" error
- Ensure session is started before generating token
- Check that form includes hidden csrf_token field
- Verify token is being submitted with form

### Session timeout too short/long
- Modify `SESSION_TIMEOUT` constant in `AuthenticationSystem.php`
- Default is 1800 seconds (30 minutes)

### Cannot login with correct credentials
- Verify database connection is working
- Check that admin_user table has been created
- Ensure password hash is correct in database
- Check error logs for authentication failures

### Redirect loop after login
- Verify session is being created properly
- Check that session cookies are enabled
- Ensure `redirect_after_login` session variable is being cleared

## Design Theme

The login page uses a dark theme with pastel colors:

- **Background:** Dark gradient (#1a1a2e to #16213e)
- **Primary container:** Dark blue (#0f3460)
- **Primary accent:** Pastel purple (#b8a9c9)
- **Text:** Light gray (#e0e0e0)
- **Error messages:** Pastel red (#ffb3ba)
- **Success messages:** Pastel green (#bae1ba)

All admin pages should maintain this consistent theme for a cohesive user experience.
