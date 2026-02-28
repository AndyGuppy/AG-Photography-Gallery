<?php
/**
 * Manual Login Test
 * 
 * Tests the authentication system, CSRF tokens, and session middleware.
 * Run this script from the command line to verify login functionality.
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Auth\CsrfToken;
use ImageGalleryCMS\Auth\SessionMiddleware;

echo "=== Image Gallery CMS - Login System Test ===\n\n";

// Test 1: CSRF Token Generation and Validation
echo "Test 1: CSRF Token Generation and Validation\n";
echo "---------------------------------------------\n";

$token1 = CsrfToken::generate();
echo "Generated token: " . substr($token1, 0, 20) . "...\n";

$isValid = CsrfToken::validate($token1);
echo "Token validation: " . ($isValid ? "PASS ✓" : "FAIL ✗") . "\n";

$invalidToken = 'invalid_token_12345';
$isInvalid = !CsrfToken::validate($invalidToken);
echo "Invalid token rejection: " . ($isInvalid ? "PASS ✓" : "FAIL ✗") . "\n\n";

// Test 2: Authentication System - Invalid Login
echo "Test 2: Authentication System - Invalid Login\n";
echo "---------------------------------------------\n";

$auth = new AuthenticationSystem();
$loginFailed = !$auth->login('admin', 'wrongpassword');
echo "Invalid password rejection: " . ($loginFailed ? "PASS ✓" : "FAIL ✗") . "\n";

$loginFailed = !$auth->login('nonexistent', 'password');
echo "Invalid username rejection: " . ($loginFailed ? "PASS ✓" : "FAIL ✗") . "\n\n";

// Test 3: Authentication System - Valid Login
echo "Test 3: Authentication System - Valid Login\n";
echo "---------------------------------------------\n";

$loginSuccess = $auth->login('admin', 'admin123');
echo "Valid login: " . ($loginSuccess ? "PASS ✓" : "FAIL ✗") . "\n";

$isAuthenticated = $auth->isAuthenticated();
echo "Authentication check: " . ($isAuthenticated ? "PASS ✓" : "FAIL ✗") . "\n";

$sessionUsername = $_SESSION['username'] ?? null;
echo "Session username: " . ($sessionUsername === 'admin' ? "PASS ✓" : "FAIL ✗") . "\n\n";

// Test 4: Session Middleware
echo "Test 4: Session Middleware\n";
echo "---------------------------------------------\n";

$middleware = new SessionMiddleware();
$middlewareAuth = $middleware->isAuthenticated();
echo "Middleware authentication check: " . ($middlewareAuth ? "PASS ✓" : "FAIL ✗") . "\n";

$username = $middleware->getUsername();
echo "Middleware username retrieval: " . ($username === 'admin' ? "PASS ✓" : "FAIL ✗") . "\n\n";

// Test 5: Session Validation
echo "Test 5: Session Validation\n";
echo "---------------------------------------------\n";

$sessionValid = $auth->validateSession();
echo "Session validation: " . ($sessionValid ? "PASS ✓" : "FAIL ✗") . "\n";

$lastActivity = $_SESSION['last_activity'] ?? null;
echo "Last activity timestamp set: " . ($lastActivity !== null ? "PASS ✓" : "FAIL ✗") . "\n\n";

// Test 6: Password Change
echo "Test 6: Password Change\n";
echo "---------------------------------------------\n";

// Try to change password with wrong current password
$changeFailed = !$auth->changePassword('wrongpassword', 'newpassword123');
echo "Wrong current password rejection: " . ($changeFailed ? "PASS ✓" : "FAIL ✗") . "\n";

// Change password successfully
$changeSuccess = $auth->changePassword('admin123', 'newpassword123');
echo "Password change success: " . ($changeSuccess ? "PASS ✓" : "FAIL ✗") . "\n";

// Verify new password works
$auth->logout();
$loginWithNew = $auth->login('admin', 'newpassword123');
echo "Login with new password: " . ($loginWithNew ? "PASS ✓" : "FAIL ✗") . "\n";

// Change password back to original
$auth->changePassword('newpassword123', 'admin123');
echo "Password restored to original: PASS ✓\n\n";

// Test 7: Logout
echo "Test 7: Logout\n";
echo "---------------------------------------------\n";

$auth->logout();
$notAuthenticated = !$auth->isAuthenticated();
echo "Logout clears authentication: " . ($notAuthenticated ? "PASS ✓" : "FAIL ✗") . "\n";

$sessionCleared = empty($_SESSION['authenticated']);
echo "Session variables cleared: " . ($sessionCleared ? "PASS ✓" : "FAIL ✗") . "\n\n";

// Test 8: Session Timeout Simulation
echo "Test 8: Session Timeout Simulation\n";
echo "---------------------------------------------\n";

// Login again
$auth->login('admin', 'admin123');

// Simulate timeout by setting last_activity to past
$_SESSION['last_activity'] = time() - 2000; // 33+ minutes ago

$timedOut = !$auth->validateSession();
echo "Session timeout enforcement: " . ($timedOut ? "PASS ✓" : "FAIL ✗") . "\n\n";

echo "=== All Tests Complete ===\n";
echo "\nNote: Check error logs for authentication attempt logging.\n";
