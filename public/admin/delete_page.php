<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;

requireAuth();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$pageId = $input['pageId'] ?? null;

if (!$pageId) {
    echo json_encode(['success' => false, 'error' => 'Page ID is required']);
    exit;
}

$db = Connection::getInstance();

try {
    $stmt = $db->prepare("DELETE FROM pages WHERE id = ?");
    $success = $stmt->execute([$pageId]);
    
    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete page']);
    }
    
} catch (Exception $e) {
    error_log("Error deleting page: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
