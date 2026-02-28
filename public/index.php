<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

$stmt = $db->query("SELECT COUNT(*) FROM media WHERE media_type = 'image'");
$totalImages = $stmt->fetchColumn();

$stmt = $db->query("SELECT * FROM media WHERE media_type = 'image' ORDER BY upload_timestamp DESC LIMIT 6");
$recentImages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AG Photography - Photography Collection</title>
    <link rel="stylesheet" href="css/dark-theme.css">
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="header-brand"><img src="images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <nav>
                <a href="index.php" class="active">Home</a>
                <a href="gallery.php">Gallery</a>
                <a href="map.php">Map</a>
                <a href="admin/login.php">Admin</a>
            </nav>
        </div>
    </header>

    <div class="hero">
        <div class="container">
            <h1>Photography Collection</h1>
            <p>Explore a curated collection of wildlife photography from around the UK</p>
            <a href="gallery.php" class="btn">Browse Gallery</a>
        </div>
    </div>

    <div class="container">
        <?php if (!empty($recentImages)): ?>
            <div style="margin: 60px 0 20px;">
                <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Recent Uploads</h2>
                <p style="color: var(--text-secondary); font-size: 16px;">Latest additions to the collection</p>
            </div>
            
            <div class="gallery-grid">
                <?php foreach ($recentImages as $image): ?>
                    <a href="media.php?id=<?php echo urlencode($image['id']); ?>" class="gallery-item">
                        <img src="serve_image.php?id=<?php echo urlencode($image['id']); ?>&size=thumbnail" 
                             alt="<?php echo htmlspecialchars($image['common_name']); ?>"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22320%22 height=%22280%22%3E%3Crect fill=%22%231a1a1a%22 width=%22320%22 height=%22280%22/%3E%3C/svg%3E'">
                        <div class="gallery-item-info">
                            <div class="gallery-item-name"><?php echo htmlspecialchars($image['common_name']); ?></div>
                            <div class="gallery-item-date"><?php echo date('F j, Y', strtotime($image['upload_timestamp'])); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div style="text-align: center; margin: 60px 0;">
                <a href="gallery.php" class="btn btn-secondary">View All <?php echo $totalImages; ?> Images</a>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📁</div>
                <h2>No images yet</h2>
                <p>Check back soon for new content</p>
            </div>
        <?php endif; ?>
    </div>
    
    <footer>
        <div class="container">
            <div class="tech-stack">
                Built with <span>PHP</span><span>MySQL</span><span>JavaScript</span><span>HTML5</span><span>CSS3</span>
            </div>
            <div class="social-links">
                <a href="https://www.facebook.com/BigGuppy2/" target="_blank" rel="noopener noreferrer" title="Facebook">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                </a>
            </div>
            <div class="author">
                Developed by <a href="https://www.facebook.com/BigGuppy2/" target="_blank" rel="noopener noreferrer">The Disabled Developer</a> (Andy Guppy)
            </div>
        </div>
    </footer>
</body>
</html>
