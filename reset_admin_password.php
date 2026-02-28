<?php
/**
 * Reset Admin Password Script
 */

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    
    // Generate new password hash for "admin123"
    $password = 'admin123';
    $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    
    echo "Resetting admin password...\n";
    
    // Update or insert admin user
    $stmt = $db->prepare("
        INSERT INTO admin_user (username, password_hash, created_at, last_password_change) 
        VALUES ('admin', ?, NOW(), NOW())
        ON DUPLICATE KEY UPDATE 
            password_hash = VALUES(password_hash),
            last_password_change = NOW()
    ");
    
    $stmt->execute([$passwordHash]);
    
    echo "✓ Admin password reset successfully!\n\n";
    echo "Login credentials:\n";
    echo "  Username: admin\n";
    echo "  Password: admin123\n\n";
    echo "You can now log in at: http://localhost/AG_Phtography/public/admin/login.php\n";
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
