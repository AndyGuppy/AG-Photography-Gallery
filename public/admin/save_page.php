<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;

requireAuth();

header('Content-Type: application/json');

$pageId = $_POST['pageId'] ?? null;
$title = $_POST['title'] ?? null;
$slug = $_POST['slug'] ?? null;
$pageType = $_POST['page_type'] ?? 'static';
$content = $_POST['content'] ?? '';
$isPublished = isset($_POST['is_published']) ? 1 : 0;

if (!$title || !$slug) {
    echo json_encode(['success' => false, 'error' => 'Title and slug are required']);
    exit;
}

// Validate slug format
if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
    echo json_encode(['success' => false, 'error' => 'Slug must contain only lowercase letters, numbers, and hyphens']);
    exit;
}

$db = Connection::getInstance();

try {
    if ($pageId) {
        // Update existing page
        $stmt = $db->prepare("
            UPDATE pages 
            SET title = ?, slug = ?, page_type = ?, content = ?, is_published = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $success = $stmt->execute([$title, $slug, $pageType, $content, $isPublished, $pageId]);
    } else {
        // Create new page
        $stmt = $db->prepare("
            INSERT INTO pages (title, slug, page_type, content, is_published, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, NOW(), NOW())
        ");
        $success = $stmt->execute([$title, $slug, $pageType, $content, $isPublished]);
    }
    
    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save page']);
    }
    
} catch (Exception $e) {
    error_log("Error saving page: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
