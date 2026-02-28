<?php
/**
 * Full Login Test - Simulates the complete login process
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Auth\CsrfToken;

echo "=== Full Login Test ===\n\n";

// Test 1: Check if admin user exists
echo "Test 1: Checking admin user in database...\n";
try {
    $db = ImageGalleryCMS\Database\Connection::getInstance();
    $stmt = $db->prepare("SELECT username, password_hash FROM admin_user WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "✓ Admin user found\n";
        
        // Test password hash
        if (password_verify('admin123', $user['password_hash'])) {
            echo "✓ Password hash is correct\n";
        } else {
            echo "✗ Password hash verification failed\n";
        }
    } else {
        echo "✗ Admin user NOT found\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n";

// Test 2: Test AuthenticationSystem login
echo "Test 2: Testing AuthenticationSystem->login()...\n";
try {
    $auth = new AuthenticationSystem();
    
    // Clear any existing session
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    
    // Start fresh session
    session_start();
    
    $loginResult = $auth->login('admin', 'admin123');
    
    if ($loginResult) {
        echo "✓ Login successful\n";
        echo "  Session authenticated: " . ($_SESSION['authenticated'] ? 'Yes' : 'No') . "\n";
        echo "  Session username: " . ($_SESSION['username'] ?? 'Not set') . "\n";
    } else {
        echo "✗ Login failed\n";
    }
} catch (Exception $e) {
    echo "✗ Login error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n";

// Test 3: Test session validation
echo "Test 3: Testing session validation...\n";
try {
    $isAuthenticated = $auth->isAuthenticated();
    
    if ($isAuthenticated) {
        echo "✓ Session is valid\n";
    } else {
        echo "✗ Session validation failed\n";
    }
} catch (Exception $e) {
    echo "✗ Validation error: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 4: Test CSRF token
echo "Test 4: Testing CSRF token...\n";
try {
    $token = CsrfToken::generate();
    echo "✓ CSRF token generated: " . substr($token, 0, 16) . "...\n";
    
    $isValid = CsrfToken::validate($token);
    if ($isValid) {
        echo "✓ CSRF token validates correctly\n";
    } else {
        echo "✗ CSRF token validation failed\n";
    }
} catch (Exception $e) {
    echo "✗ CSRF error: " . $e->getMessage() . "\n";
}

echo "\n=== All Tests Complete ===\n";
echo "\nYou can now try logging in at:\n";
echo "http://localhost/AG_Phtography/public/admin/login.php\n";
echo "\nCredentials:\n";
echo "Username: admin\n";
echo "Password: admin123\n";
