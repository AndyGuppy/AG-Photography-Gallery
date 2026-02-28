<?php
/**
 * Test Login Database
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    echo "Database connected\n\n";
    
    // Check admin_user table
    $stmt = $db->query("SELECT username, created_at FROM admin_user");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Users in admin_user table: " . count($users) . "\n";
    foreach ($users as $user) {
        echo "- Username: " . $user['username'] . "\n";
        echo "  Created: " . $user['created_at'] . "\n";
    }
    
    // Test password verification
    if (count($users) > 0) {
        echo "\nTesting password verification for 'admin'...\n";
        $stmt = $db->prepare("SELECT password_hash FROM admin_user WHERE username = 'admin'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $testPassword = 'admin123';
            if (password_verify($testPassword, $result['password_hash'])) {
                echo "✓ Password 'admin123' verifies correctly\n";
            } else {
                echo "✗ Password 'admin123' does NOT verify\n";
            }
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
