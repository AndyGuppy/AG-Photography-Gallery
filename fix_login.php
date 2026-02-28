<?php
/**
 * Comprehensive Login Fix Script
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

echo "=== Login Fix Script ===\n\n";

try {
    $db = Connection::getInstance();
    echo "✓ Database connected\n\n";
    
    // Check if admin_user table exists
    echo "Checking admin_user table...\n";
    $stmt = $db->query("SHOW TABLES LIKE 'admin_user'");
    if ($stmt->rowCount() === 0) {
        echo "✗ admin_user table does not exist!\n";
        echo "Run: php rebuild_database.php\n";
        exit(1);
    }
    echo "✓ admin_user table exists\n\n";
    
    // Delete existing admin user
    echo "Removing existing admin user...\n";
    $db->exec("DELETE FROM admin_user WHERE username = 'admin'");
    echo "✓ Existing user removed\n\n";
    
    // Create new admin user with known password
    echo "Creating new admin user...\n";
    $password = 'admin123';
    $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    
    $stmt = $db->prepare("
        INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
        VALUES ('admin', ?, NOW(), NOW())
    ");
    $stmt->execute([$passwordHash]);
    echo "✓ Admin user created\n\n";
    
    // Verify the user was created
    echo "Verifying admin user...\n";
    $stmt = $db->prepare("SELECT username, password_hash FROM admin_user WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "✓ User found in database\n";
        echo "  Username: " . $user['username'] . "\n";
        
        // Test password verification
        if (password_verify($password, $user['password_hash'])) {
            echo "✓ Password verification works!\n\n";
        } else {
            echo "✗ Password verification failed!\n\n";
        }
    } else {
        echo "✗ User not found in database!\n\n";
    }
    
    echo "=== Login Credentials ===\n";
    echo "Username: admin\n";
    echo "Password: admin123\n\n";
    echo "Login URL: http://localhost/AG_Phtography/public/admin/login.php\n\n";
    echo "If login still fails, check:\n";
    echo "1. Clear browser cookies/cache\n";
    echo "2. Try incognito/private browsing mode\n";
    echo "3. Check Apache error logs\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
