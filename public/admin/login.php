<?php
/**
 * Admin Login Page
 * 
 * Provides authentication interface for the single administrator.
 * Features dark theme with pastel colors and CSRF protection.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Auth\CsrfToken;
use ImageGalleryCMS\Auth\SecurityMiddleware;

// Apply security headers
SecurityMiddleware::applySecurityHeaders();

$auth = new AuthenticationSystem();
$error = '';
$success = false;

// Redirect if already authenticated
if ($auth->isAuthenticated()) {
    $redirectUrl = $_SESSION['redirect_after_login'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    header('Location: ' . $redirectUrl);
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    // Check rate limit
    $clientIp = SecurityMiddleware::getClientIp();
    $rateLimitKey = $username . '_' . $clientIp;
    
    if (!SecurityMiddleware::checkRateLimit($rateLimitKey)) {
        $error = 'Too many login attempts. Please try again in 15 minutes.';
    } elseif (!CsrfToken::validate($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        // Attempt login
        if ($auth->login($username, $password)) {
            $success = true;
            
            // Reset rate limit on successful login
            SecurityMiddleware::resetRateLimit($rateLimitKey);
            
            // Redirect to requested page or dashboard
            $redirectUrl = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirectUrl);
            exit;
        } else {
            $error = 'Invalid username or password.';
            
            // Record failed attempt
            SecurityMiddleware::recordFailedAttempt($rateLimitKey);
        }
    }
}

// Generate CSRF token for the form
$csrfToken = CsrfToken::generate();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - AG Photography</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #000000;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #e0e0e0;
        }
        
        .login-container {
            background: #1a1a2e;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(168, 218, 220, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 420px;
            border: 2px solid #a8dadc;
            margin: 20px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }
        
        .login-header .header-brand {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 12px;
            transition: all 0.4s ease;
            border: 1px solid transparent;
            background: rgba(0, 0, 0, 0.3);
            margin-bottom: 16px;
        }
        
        .login-header .header-brand:hover {
            background: rgba(168, 218, 220, 0.08);
            border-color: rgba(168, 218, 220, 0.3);
        }
        
        .login-header .header-logo {
            height: 40px;
            filter: drop-shadow(0 4px 8px rgba(168, 218, 220, 0.4));
        }
        
        .login-header h1 {
            color: #e0e0e0;
            font-size: 28px;
            font-weight: 300;
            margin: 0;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-family: 'Playfair Display', 'Georgia', 'Times New Roman', serif;
            background: linear-gradient(135deg, #ffffff 0%, #a8dadc 50%, #e0e0e0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .login-header p {
            color: #a8dadc;
            font-size: 14px;
            margin-top: 8px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-group label {
            display: block;
            color: #a8dadc;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            background: #0a0a0a;
            border: 2px solid #a8dadc;
            border-radius: 6px;
            color: #e0e0e0;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #a8dadc;
            box-shadow: 0 0 0 3px rgba(168, 218, 220, 0.2);
            background: #000000;
        }
        
        .form-group input::placeholder {
            color: #6c7a89;
        }
        
        .error-message {
            background: rgba(233, 69, 96, 0.15);
            border: 2px solid rgba(233, 69, 96, 0.3);
            color: #ffb3ba;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .success-message {
            background: rgba(168, 218, 220, 0.15);
            border: 2px solid rgba(168, 218, 220, 0.3);
            color: #a8dadc;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #e94560;
            color: #ffffff;
            border: 2px solid #a8dadc;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            background: #d63851;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(233, 69, 96, 0.3);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .login-footer {
            margin-top: 24px;
            text-align: center;
            color: #a8dadc;
            font-size: 13px;
        }
        
        .login-footer a {
            color: #a8dadc;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .login-footer a:hover {
            color: #ffffff;
        }
        
        .site-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #000000;
            border-top: 2px solid #a8dadc;
            padding: 20px;
            text-align: center;
            color: #a8dadc;
            font-size: 12px;
            line-height: 1.6;
        }
        
        .site-footer .tech-stack {
            margin-bottom: 8px;
            color: #e0e0e0;
        }
        
        .site-footer .tech-stack span {
            display: inline-block;
            margin: 0 8px;
            padding: 4px 8px;
            background: rgba(168, 218, 220, 0.1);
            border-radius: 4px;
            font-size: 11px;
        }
        
        .site-footer .author {
            color: #a8dadc;
            font-weight: 500;
        }
        
        .site-footer .author a {
            color: #e94560;
            text-decoration: none;
            font-weight: 600;
        }
        
        .site-footer .author a:hover {
            color: #ffffff;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <a href="index.php" class="header-brand"><img src="../images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <p>Administrator Login</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message">
                Login successful! Redirecting...
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            
            <div class="form-group">
                <label for="username">Username</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    placeholder="Enter your username"
                    required 
                    autofocus
                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    placeholder="Enter your password"
                    required
                >
            </div>
            
            <button type="submit" class="btn-login">
                Sign In
            </button>
        </form>
        
        <div class="login-footer">
            <p>&copy; <?php echo date('Y'); ?> AG Photography</p>
        </div>
    </div>
    
    <footer class="site-footer">
        <div class="tech-stack">
            Built with <span>PHP</span><span>MySQL</span><span>JavaScript</span><span>HTML5</span><span>CSS3</span>
        </div>
        <div class="author">
            Developed by <a href="#" target="_blank">The Disabled Developer</a> (Andy Guppy)
        </div>
    </footer>
</body>
</html>
