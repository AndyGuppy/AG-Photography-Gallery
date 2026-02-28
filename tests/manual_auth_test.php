<?php
/**
 * Manual Authentication System Test
 * 
 * This script manually tests the AuthenticationSystem class functionality.
 * Run this from the command line: php tests/manual_auth_test.php
 */

require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Auth\AuthenticationSystem;
use ImageGalleryCMS\Database\Connection;

echo "=== Authentication System Manual Test ===\n\n";

try {
    $db = Connection::getInstance();
    $auth = new AuthenticationSystem($db);
    
    // Test 1: Check if admin user exists
    echo "Test 1: Checking for admin user...\n";
    $stmt = $db->prepare('SELECT id, username FROM admin_user LIMIT 1');
    $stmt->execute();
    $adminUser = $stmt->fetch();
    
    if ($adminUser) {
        echo "✓ Admin user found: {$adminUser['username']}\n\n";
    } else {
        echo "✗ No admin user found. Creating test admin user...\n";
        
        // Create a test admin user
        $testUsername = 'admin';
        $testPassword = 'admin123';
        $passwordHash = AuthenticationSystem::hashPassword($testPassword);
        
        $stmt = $db->prepare(
            'INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
             VALUES (:username, :password_hash, NOW(), NOW())'
        );
        
        $stmt->execute([
            'username' => $testUsername,
            'password_hash' => $passwordHash
        ]);
        
        echo "✓ Test admin user created (username: admin, password: admin123)\n\n";
        $adminUser = ['username' => $testUsername];
    }
    
    // Test 2: Test login with invalid credentials
    echo "Test 2: Testing login with invalid credentials...\n";
    $result = $auth->login($adminUser['username'], 'wrongpassword');
    if (!$result) {
        echo "✓ Invalid login correctly rejected\n\n";
    } else {
        echo "✗ Invalid login was accepted (should have been rejected)\n\n";
    }
    
    // Test 3: Test login with valid credentials
    echo "Test 3: Testing login with valid credentials...\n";
    $result = $auth->login($adminUser['username'], 'admin123');
    if ($result) {
        echo "✓ Valid login accepted\n\n";
    } else {
        echo "✗ Valid login was rejected (should have been accepted)\n\n";
    }
    
    // Test 4: Test session validation
    echo "Test 4: Testing session validation...\n";
    $isAuthenticated = $auth->isAuthenticated();
    if ($isAuthenticated) {
        echo "✓ Session is valid after login\n\n";
    } else {
        echo "✗ Session is invalid after login (should be valid)\n\n";
    }
    
    // Test 5: Test session data
    echo "Test 5: Checking session data...\n";
    if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
        echo "✓ Session authenticated flag is set\n";
    }
    if (isset($_SESSION['username']) && $_SESSION['username'] === $adminUser['username']) {
        echo "✓ Session username is correct\n";
    }
    if (isset($_SESSION['last_activity'])) {
        echo "✓ Session last_activity timestamp is set\n";
    }
    echo "\n";
    
    // Test 6: Test password change with wrong current password
    echo "Test 6: Testing password change with wrong current password...\n";
    $result = $auth->changePassword('wrongpassword', 'newpassword123');
    if (!$result) {
        echo "✓ Password change correctly rejected with wrong current password\n\n";
    } else {
        echo "✗ Password change accepted with wrong current password (should have been rejected)\n\n";
    }
    
    // Test 7: Test password change with correct current password
    echo "Test 7: Testing password change with correct current password...\n";
    $result = $auth->changePassword('admin123', 'newpassword123');
    if ($result) {
        echo "✓ Password change accepted with correct current password\n\n";
        
        // Change it back for future tests
        $auth->changePassword('newpassword123', 'admin123');
    } else {
        echo "✗ Password change rejected with correct current password (should have been accepted)\n\n";
    }
    
    // Test 8: Test logout
    echo "Test 8: Testing logout...\n";
    $auth->logout();
    $isAuthenticated = $auth->isAuthenticated();
    if (!$isAuthenticated) {
        echo "✓ Session is invalid after logout\n\n";
    } else {
        echo "✗ Session is still valid after logout (should be invalid)\n\n";
    }
    
    // Test 9: Test session timeout (simulated)
    echo "Test 9: Testing session timeout simulation...\n";
    $auth->login($adminUser['username'], 'admin123');
    
    // Manually set last_activity to simulate timeout
    $_SESSION['last_activity'] = time() - 1900; // 31 minutes ago (past 30 min timeout)
    
    $isAuthenticated = $auth->isAuthenticated();
    if (!$isAuthenticated) {
        echo "✓ Session correctly timed out after 30 minutes of inactivity\n\n";
    } else {
        echo "✗ Session did not time out (should have timed out)\n\n";
    }
    
    echo "=== All Tests Completed ===\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
