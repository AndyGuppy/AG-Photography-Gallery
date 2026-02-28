<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Build query with search
$whereClause = "WHERE 1=1"; // Show both images and videos
$params = [];

if ($search) {
    $whereClause .= " AND common_name LIKE ?";
    $params[] = '%' . $search . '%';
}

$stmt = $db->prepare("SELECT * FROM media $whereClause ORDER BY upload_timestamp DESC LIMIT ? OFFSET ?");
$params[] = $perPage;
$params[] = $offset;
$stmt->execute($params);
$media = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $db->prepare("SELECT COUNT(*) FROM media $whereClause");
$countParams = $search ? ['%' . $search . '%'] : [];
$stmt->execute($countParams);
$totalMedia = $stmt->fetchColumn();
$totalPages = ceil($totalMedia / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery - AG Photography</title>
    <link rel="stylesheet" href="css/dark-theme.css">
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="header-brand"><img src="images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <nav>
                <a href="index.php">Home</a>
                <a href="gallery.php" class="active">Gallery</a>
                <a href="map.php">Map</a>
                <a href="admin/login.php">Admin</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 40px 0 20px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Gallery</h2>
            <p style="color: var(--text-secondary); font-size: 16px;"><?php echo $totalMedia; ?> items<?php echo $search ? ' matching "' . htmlspecialchars($search) . '"' : ' in collection'; ?></p>
        </div>

        <!-- Search Bar -->
        <div style="background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); padding: 20px; margin-bottom: 32px;">
            <form method="GET" action="gallery.php" style="display: flex; gap: 12px;">
                <input type="text" 
                       name="search" 
                       placeholder="Search by name..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       style="flex: 1; padding: 12px 16px; background: var(--bg-tertiary); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); color: var(--text-primary); font-size: 15px;">
                <button type="submit" class="btn">Search</button>
                <?php if ($search): ?>
                    <a href="gallery.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        
        <?php if (empty($media)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📁</div>
                <h2>No media yet</h2>
                <p>Check back soon for new content</p>
            </div>
        <?php else: ?>
            <div style="margin: 40px 0 20px;">
                <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Gallery</h2>
                <p style="color: var(--text-secondary); font-size: 16px;"><?php echo $totalMedia; ?> items in collection</p>
            </div>
            
            <div class="gallery-grid">
                <?php foreach ($media as $item): ?>
                    <a href="media.php?id=<?php echo urlencode($item['id']); ?>" class="gallery-item">
                        <?php if ($item['media_type'] === 'video'): ?>
                            <div style="position: relative;">
                                <img src="serve_image.php?id=<?php echo urlencode($item['id']); ?>&size=thumbnail" 
                                     alt="<?php echo htmlspecialchars($item['common_name']); ?>"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22320%22 height=%22280%22%3E%3Crect fill=%22%231a1a1a%22 width=%22320%22 height=%22280%22/%3E%3C/svg%3E'">
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(0,0,0,0.7); border-radius: 50%; width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; font-size: 24px;">
                                    ▶️
                                </div>
                                <?php if ($item['duration_seconds']): ?>
                                    <div style="position: absolute; bottom: 8px; right: 8px; background: rgba(0,0,0,0.8); padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                        <?php echo gmdate('i:s', $item['duration_seconds']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <img src="serve_image.php?id=<?php echo urlencode($item['id']); ?>&size=thumbnail" 
                                 alt="<?php echo htmlspecialchars($item['common_name']); ?>"
                                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22320%22 height=%22280%22%3E%3Crect fill=%22%231a1a1a%22 width=%22320%22 height=%22280%22/%3E%3C/svg%3E'">
                        <?php endif; ?>
                        <div class="gallery-item-info">
                            <div class="gallery-item-name"><?php echo htmlspecialchars($item['common_name']); ?></div>
                            <div class="gallery-item-date"><?php echo date('F j, Y', strtotime($item['upload_timestamp'])); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>">← Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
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
