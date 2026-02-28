<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Auth\AuthenticationSystem;

$pdo = Connection::getInstance();

// Generate correct password hash for 'admin123'
$password = 'admin123';
$hash = AuthenticationSystem::hashPassword($password);

echo "Updating admin password...\n";
echo "New hash: " . substr($hash, 0, 30) . "...\n";

$stmt = $pdo->prepare('UPDATE admin_user SET password_hash = :hash WHERE username = :username');
$stmt->execute([
    'hash' => $hash,
    'username' => 'admin'
]);

echo "Password updated successfully!\n";
echo "\nVerifying...\n";

$verified = password_verify($password, $hash);
echo "Verification: " . ($verified ? "SUCCESS ✓" : "FAILED ✗") . "\n";
