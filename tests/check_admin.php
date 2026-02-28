<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$pdo = Connection::getInstance();
$result = $pdo->query('SELECT id, username, created_at FROM admin_user');

echo "Admin users in database:\n";
$users = $result->fetchAll();
if (empty($users)) {
    echo "No admin users found.\n";
} else {
    foreach ($users as $user) {
        echo "- ID: {$user['id']}, Username: {$user['username']}, Created: {$user['created_at']}\n";
    }
}
