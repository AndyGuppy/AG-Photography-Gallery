<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;

requireAuth();

$db = Connection::getInstance();

// Get all pages
$stmt = $db->query("SELECT * FROM pages ORDER BY created_at DESC");
$pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Manager - AG Photography</title>
    <link rel="stylesheet" href="../css/admin-theme.css">
    <style>
        .pages-grid {
            display: grid;
            gap: 16px;
            margin: 24px 0;
        }
        
        .page-card {
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-info h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .page-meta {
            display: flex;
            gap: 16px;
            font-size: 13px;
            color: var(--text-secondary);
        }
        
        .page-actions {
            display: flex;
            gap: 8px;
        }
        
        .page-actions a,
        .page-actions button {
            padding: 8px 16px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .page-actions a {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
        }
        
        .page-actions a:hover {
            background: var(--bg-elevated);
        }
        
        .page-actions button {
            background: transparent;
            border: 1px solid var(--border-subtle);
            color: var(--text-secondary);
            cursor: pointer;
        }
        
        .page-actions button:hover {
            border-color: #ef4444;
            color: #ef4444;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-published {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }
        
        .status-draft {
            background: rgba(251, 191, 36, 0.1);
            color: #fbbf24;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="header-brand"><img src="../images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <nav>
                <a href="index.php">Dashboard</a>
                <a href="upload.php">Upload</a>
                <a href="media.php">Media Library</a>
                <a href="map.php">Map View</a>
                <a href="pages.php" class="active">Pages</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 32px 0 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Pages</h2>
                <p style="color: var(--text-secondary); font-size: 16px;">Manage static and dynamic pages</p>
            </div>
            <a href="page_edit.php" class="btn">+ New Page</a>
        </div>

        <?php if (empty($pages)): ?>
            <div style="padding: 60px 20px; text-align: center; background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: var(--radius-xl);">
                <div style="font-size: 48px; margin-bottom: 16px;">📄</div>
                <h3 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">No Pages Yet</h3>
                <p style="color: var(--text-secondary); margin-bottom: 24px;">Create your first page to get started</p>
                <a href="page_edit.php" class="btn">Create Page</a>
            </div>
        <?php else: ?>
            <div class="pages-grid">
                <?php foreach ($pages as $page): ?>
                    <div class="page-card">
                        <div class="page-info">
                            <h3><?php echo htmlspecialchars($page['title']); ?></h3>
                            <div class="page-meta">
                                <span>Slug: /<?php echo htmlspecialchars($page['slug']); ?></span>
                                <span>Type: <?php echo ucfirst($page['page_type']); ?></span>
                                <span class="status-badge <?php echo $page['is_published'] ? 'status-published' : 'status-draft'; ?>">
                                    <?php echo $page['is_published'] ? 'Published' : 'Draft'; ?>
                                </span>
                            </div>
                        </div>
                        <div class="page-actions">
                            <a href="../page.php?slug=<?php echo urlencode($page['slug']); ?>" target="_blank">View</a>
                            <a href="page_edit.php?id=<?php echo $page['id']; ?>">Edit</a>
                            <button onclick="deletePage(<?php echo $page['id']; ?>)">Delete</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        async function deletePage(pageId) {
            if (!confirm('Are you sure you want to delete this page?')) return;
            
            try {
                const response = await fetch('delete_page.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ pageId })
                });
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Error deleting page: ' + error.message);
            }
        }
    </script>
</body>
</html>
