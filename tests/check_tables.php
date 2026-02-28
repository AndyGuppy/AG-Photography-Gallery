<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$pdo = Connection::getInstance();
$result = $pdo->query('SHOW TABLES');

echo "Tables in database:\n";
$tables = $result->fetchAll(PDO::FETCH_COLUMN);
if (empty($tables)) {
    echo "No tables found.\n";
} else {
    foreach ($tables as $table) {
        echo "- " . $table . "\n";
    }
}
