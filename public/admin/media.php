<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Database\SearchCriteria;

// Require authentication
requireAuth();

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);

// Get search parameters
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$mediaType = isset($_GET['type']) ? $_GET['type'] : null;

// Build search criteria
$criteria = new SearchCriteria([
    'commonName' => $search ?: null,
    'mediaType' => $mediaType,
    'page' => $page,
    'pageSize' => 20,
    'sortBy' => 'upload_timestamp',
    'sortOrder' => 'DESC'
]);

// Get media
$mediaItems = $metadataDb->searchMedia($criteria);

// Get total count for pagination
$stmt = $db->prepare("SELECT COUNT(*) FROM media WHERE common_name LIKE ?");
$stmt->execute(['%' . $search . '%']);
$totalItems = $stmt->fetchColumn();
$totalPages = ceil($totalItems / 20);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media Library - AG Photography</title>
    <link rel="stylesheet" href="../css/admin-theme.css">
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="header-brand"><img src="../images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <nav>
                <a href="index.php">Dashboard</a>
                <a href="upload.php">Upload</a>
                <a href="media.php" class="active">Media Library</a>
                <a href="map.php">Map View</a>
                <a href="pages.php">Pages</a>
                <a href="logs.php">Logs</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 40px 0 32px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Media Library</h2>
            <p style="color: var(--text-secondary); font-size: 16px;">Manage your uploaded images</p>
        </div>
        <div class="controls">
            <div class="search-box">
                <form method="GET" action="media.php">
                    <input type="text" name="search" placeholder="Search by common name..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
            <a href="upload.php" class="btn">+ Upload New</a>
            <button class="btn btn-secondary" id="bulkSelectBtn">Select Multiple</button>
        </div>

        <div class="bulk-actions" id="bulkActions">
            <span id="selectedCount">0 selected</span>
            <button class="btn btn-delete" id="bulkDeleteBtn">Delete Selected</button>
            <button class="btn-secondary btn" id="cancelSelectBtn">Cancel</button>
        </div>

        <?php if (empty($mediaItems)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📁</div>
                <h2>No media found</h2>
                <p>Upload your first image to get started</p>
                <a href="upload.php" class="btn" style="margin-top: 20px;">Upload Now</a>
            </div>
        <?php else: ?>
            <div class="media-grid">
                <?php foreach ($mediaItems as $item): ?>
                    <div class="media-card" data-id="<?php echo htmlspecialchars($item->id); ?>">
                        <img src="../serve_image.php?id=<?php echo urlencode($item->id); ?>&size=thumbnail" 
                             alt="<?php echo htmlspecialchars($item->commonName); ?>"
                             class="media-thumbnail"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22250%22 height=%22200%22%3E%3Crect fill=%22%230f3460%22 width=%22250%22 height=%22200%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 fill=%22%23a8dadc%22%3ENo Image%3C/text%3E%3C/svg%3E'">
                        <div class="media-info">
                            <div class="media-name"><?php echo htmlspecialchars($item->commonName); ?></div>
                            <div class="media-meta">
                                <?php echo $item->mediaType === 'image' ? '🖼️' : '🎥'; ?>
                                <?php echo strtoupper($item->originalFormat); ?>
                            </div>
                            <div class="media-meta">
                                📅 <?php echo $item->uploadTimestamp->format('M d, Y'); ?>
                            </div>
                            <div class="media-meta">
                                💾 <?php echo number_format($item->fileSizeBytes / 1024 / 1024, 2); ?> MB
                            </div>
                            <div class="media-actions">
                                <a href="edit.php?id=<?php echo urlencode($item->id); ?>" class="btn-edit">Edit</a>
                                <button class="btn-delete" onclick="deleteMedia('<?php echo htmlspecialchars($item->id); ?>')">Delete</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">← Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        function deleteMedia(mediaId) {
            // Find and fade out the card immediately for better UX
            const cards = document.querySelectorAll('.media-card');
            let card = null;
            cards.forEach(c => {
                if (c.getAttribute('data-id') === mediaId) {
                    card = c;
                }
            });
            
            if (card) {
                card.style.opacity = '0.5';
                card.style.pointerEvents = 'none';
            }

            fetch('delete_media.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ mediaId: mediaId })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Server returned ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                console.log('Server response:', text);
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        // Remove the card from DOM
                        if (card) {
                            card.remove();
                        }
                        // Reload after a short delay to update counts
                        setTimeout(function() { location.reload(); }, 500);
                    } else {
                        alert('Error: ' + data.error);
                        if (card) {
                            card.style.opacity = '1';
                            card.style.pointerEvents = 'auto';
                        }
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    alert('Server returned invalid response. Check console for details.');
                    if (card) {
                        card.style.opacity = '1';
                        card.style.pointerEvents = 'auto';
                    }
                }
            })
            .catch(error => {
                console.error('Delete error:', error);
                alert('Error deleting media: ' + error.message);
                if (card) {
                    card.style.opacity = '1';
                    card.style.pointerEvents = 'auto';
                }
            });
        }

        // Bulk selection functionality
        let bulkMode = false;
        const selectedItems = new Set();

        document.getElementById('bulkSelectBtn').addEventListener('click', () => {
            bulkMode = true;
            document.getElementById('bulkActions').classList.add('active');
            document.querySelectorAll('.media-card').forEach(card => {
                card.style.cursor = 'pointer';
                card.addEventListener('click', toggleSelection);
            });
        });

        document.getElementById('cancelSelectBtn').addEventListener('click', () => {
            bulkMode = false;
            selectedItems.clear();
            document.getElementById('bulkActions').classList.remove('active');
            document.querySelectorAll('.media-card').forEach(card => {
                card.classList.remove('selected');
                card.removeEventListener('click', toggleSelection);
            });
        });

        function toggleSelection(e) {
            if (!bulkMode) return;
            e.stopPropagation();
            
            const card = e.currentTarget;
            const id = card.dataset.id;
            
            if (selectedItems.has(id)) {
                selectedItems.delete(id);
                card.style.border = 'none';
            } else {
                selectedItems.add(id);
                card.style.border = '3px solid #e94560';
            }
            
            document.getElementById('selectedCount').textContent = selectedItems.size + ' selected';
        }

        document.getElementById('bulkDeleteBtn').addEventListener('click', () => {
            if (selectedItems.size === 0) {
                alert('No items selected');
                return;
            }

            if (!confirm(`Delete ${selectedItems.size} items? This cannot be undone.`)) {
                return;
            }

            fetch('delete_media.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ mediaIds: Array.from(selectedItems) })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            });
        });
    </script>
</body>
</html>
