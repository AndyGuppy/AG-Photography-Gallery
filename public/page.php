<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$slug = $_GET['slug'] ?? null;

if (!$slug) {
    header('Location: index.php');
    exit;
}

$db = Connection::getInstance();

// Get page by slug
$stmt = $db->prepare("SELECT * FROM pages WHERE slug = ? AND is_published = 1");
$stmt->execute([$slug]);
$page = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$page) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Page Not Found - AG Photography</title>
        <link rel="stylesheet" href="css/dark-theme.css">
    </head>
    <body>
        <header>
            <div class="container">
                <a href="index.php" class="header-brand"><img src="images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
                <nav>
                    <a href="index.php">Home</a>
                    <a href="gallery.php">Gallery</a>
                    <a href="map.php">Map</a>
                </nav>
            </div>
        </header>

        <div class="container">
            <div style="padding: 60px 20px; text-align: center;">
                <div style="font-size: 48px; margin-bottom: 16px;">404</div>
                <h2 style="font-size: 24px; font-weight: 600; margin-bottom: 8px;">Page Not Found</h2>
                <p style="color: var(--text-secondary); margin-bottom: 24px;">The page you're looking for doesn't exist</p>
                <a href="index.php" class="btn">Go Home</a>
            </div>
        </div>

        <footer>
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> AG Photography. All rights reserved.</p>
            </div>
        </footer>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page['title']); ?> - AG Photography</title>
    <link rel="stylesheet" href="css/dark-theme.css">
    <style>
        .page-content {
            max-width: 800px;
            margin: 40px auto;
            padding: 32px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
            line-height: 1.8;
        }
        
        .page-content h1,
        .page-content h2,
        .page-content h3 {
            margin-top: 24px;
            margin-bottom: 16px;
        }
        
        .page-content p {
            margin-bottom: 16px;
        }
        
        .page-content a {
            color: var(--accent-primary);
            text-decoration: underline;
        }
        
        .page-content a:hover {
            color: var(--accent-hover);
        }
        
        .page-content img {
            max-width: 100%;
            border-radius: var(--radius-md);
            margin: 16px 0;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="header-brand"><img src="images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <nav>
                <a href="index.php">Home</a>
                <a href="gallery.php">Gallery</a>
                <a href="map.php">Map</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 32px 0 20px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">
                <?php echo htmlspecialchars($page['title']); ?>
            </h2>
        </div>

        <div class="page-content">
            <?php echo $page['content']; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> AG Photography. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
