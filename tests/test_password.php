<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$pdo = Connection::getInstance();
$result = $pdo->query('SELECT password_hash FROM admin_user WHERE username = "admin"');
$user = $result->fetch();

echo "Testing password verification:\n";
echo "Password hash from DB: " . substr($user['password_hash'], 0, 30) . "...\n";

$password = 'admin123';
$verified = password_verify($password, $user['password_hash']);

echo "Password 'admin123' verification: " . ($verified ? "SUCCESS" : "FAILED") . "\n";

// Test generating a new hash
$newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
echo "\nNew hash generated: " . substr($newHash, 0, 30) . "...\n";
$newVerified = password_verify($password, $newHash);
echo "New hash verification: " . ($newVerified ? "SUCCESS" : "FAILED") . "\n";
