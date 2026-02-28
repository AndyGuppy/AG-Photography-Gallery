<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Auth\SecurityMiddleware;

// Apply security headers
SecurityMiddleware::applySecurityHeaders();

requireAuth();

$db = Connection::getInstance();

// Get statistics
$stmt = $db->query("SELECT COUNT(*) FROM media WHERE media_type = 'image'");
$totalImages = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM media WHERE media_type = 'video'");
$totalVideos = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM media m JOIN exif_data e ON m.id = e.media_id WHERE e.gps_latitude IS NOT NULL");
$geotaggedMedia = $stmt->fetchColumn();

$stmt = $db->query("SELECT * FROM media ORDER BY upload_timestamp DESC LIMIT 5");
$recentUploads = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AG Photography</title>
    <link rel="stylesheet" href="../css/admin-theme.css">
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="header-brand"><img src="../images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <nav>
                <a href="index.php" class="active">Dashboard</a>
                <a href="upload.php">Upload</a>
                <a href="media.php">Media Library</a>
                <a href="map.php">Map View</a>
                <a href="pages.php">Pages</a>
                <a href="logs.php">Logs</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 40px 0 32px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Dashboard</h2>
            <p style="color: var(--text-secondary); font-size: 16px;">Overview of your media library</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalImages; ?></div>
                <div class="stat-label">📷 Images</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalVideos; ?></div>
                <div class="stat-label">🎥 Videos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $geotaggedMedia; ?></div>
                <div class="stat-label">📍 Geotagged</div>
            </div>
        </div>

        <div class="section">
            <h2>Quick Actions</h2>
            <div class="quick-actions">
                <a href="upload.php" class="action-btn">📤 Upload Media</a>
                <a href="media.php" class="action-btn">📁 Browse Library</a>
                <a href="../index.php" class="action-btn" target="_blank">🌐 View Public Site</a>
            </div>
        </div>

        <div class="section">
            <h2>Recent Uploads</h2>
            <?php if (empty($recentUploads)): ?>
                <p style="color: var(--text-secondary);">No uploads yet. <a href="upload.php" style="color: var(--accent-primary);">Upload your first image</a></p>
            <?php else: ?>
                <?php foreach ($recentUploads as $item): ?>
                    <div class="recent-item">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <img src="../serve_image.php?id=<?php echo urlencode($item['id']); ?>&size=thumbnail" 
                                 alt="<?php echo htmlspecialchars($item['common_name']); ?>"
                                 style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-subtle);"
                                 onerror="this.style.display='none'">
                            <div>
                                <div class="recent-item-name"><?php echo htmlspecialchars($item['common_name']); ?></div>
                                <div class="recent-item-date"><?php echo date('M d, Y H:i', strtotime($item['upload_timestamp'])); ?></div>
                            </div>
                        </div>
                        <a href="edit.php?id=<?php echo urlencode($item['id']); ?>">View →</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
