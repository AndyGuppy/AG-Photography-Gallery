<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;

requireAuth();

$db = Connection::getInstance();
$pageId = $_GET['id'] ?? null;
$page = null;

if ($pageId) {
    $stmt = $db->prepare("SELECT * FROM pages WHERE id = ?");
    $stmt->execute([$pageId]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page ? 'Edit' : 'New'; ?> Page - AG Photography</title>
    <link rel="stylesheet" href="../css/admin-theme.css">
    <link rel="stylesheet" href="../js/quill/quill.snow.css">
    <style>
        .editor-form {
            max-width: 1000px;
            margin: 24px auto;
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
            padding: 32px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            color: var(--text-primary);
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent-primary);
        }
        
        /* Quill Editor Styling */
        #editor-container {
            min-height: 400px;
            background: white;
            color: #000;
            border-radius: var(--radius-md);
        }
        
        .ql-toolbar {
            background: #f3f3f3;
            border-top-left-radius: var(--radius-md);
            border-top-right-radius: var(--radius-md);
        }
        
        .ql-container {
            font-size: 14px;
            border-bottom-left-radius: var(--radius-md);
            border-bottom-right-radius: var(--radius-md);
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 32px;
        }
        
        .form-actions button {
            flex: 1;
            padding: 14px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .btn-save {
            background: var(--accent-primary);
            border: 1px solid var(--accent-primary);
            color: white;
        }
        
        .btn-save:hover {
            background: var(--accent-hover);
        }
        
        .btn-cancel {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
        }
        
        .btn-cancel:hover {
            background: var(--bg-elevated);
        }
        
        .btn-insert-image {
            margin-bottom: 16px;
            padding: 10px 20px;
            background: var(--accent-primary);
            border: 1px solid var(--accent-primary);
            color: white;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-insert-image:hover {
            background: var(--accent-hover);
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        /* Media Picker Modal */
        .media-picker-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: 10000;
            overflow-y: auto;
        }
        
        .media-picker-modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .media-picker-content {
            background: var(--bg-secondary);
            border-radius: var(--radius-xl);
            padding: 32px;
            max-width: 1200px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .media-picker-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .media-picker-header h3 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
        }
        
        .media-picker-close {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
            padding: 8px 16px;
            border-radius: var(--radius-md);
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        
        .media-picker-close:hover {
            background: var(--bg-elevated);
        }
        
        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 24px;
        }
        
        .media-item {
            background: var(--bg-tertiary);
            border: 2px solid var(--border-subtle);
            border-radius: var(--radius-md);
            padding: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .media-item:hover {
            border-color: var(--accent-primary);
            transform: translateY(-2px);
        }
        
        .media-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            margin-bottom: 8px;
        }
        
        .media-item-name {
            font-size: 12px;
            color: var(--text-secondary);
            text-align: center;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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
        <a href="pages.php" class="back-link">← Back to Pages</a>

        <div style="margin: 32px 0 20px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">
                <?php echo $page ? 'Edit' : 'New'; ?> Page
            </h2>
        </div>

        <form id="pageForm" class="editor-form">
            <input type="hidden" name="pageId" value="<?php echo $page['id'] ?? ''; ?>">
            
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($page['title'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Slug (URL path)</label>
                <input type="text" name="slug" value="<?php echo htmlspecialchars($page['slug'] ?? ''); ?>" required pattern="[a-z0-9-]+" title="Only lowercase letters, numbers, and hyphens">
            </div>
            
            <div class="form-group">
                <label>Page Type</label>
                <select name="page_type">
                    <option value="static" <?php echo ($page['page_type'] ?? 'static') === 'static' ? 'selected' : ''; ?>>Static</option>
                    <option value="dynamic" <?php echo ($page['page_type'] ?? '') === 'dynamic' ? 'selected' : ''; ?>>Dynamic</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Content</label>
                <button type="button" class="btn-insert-image" onclick="openMediaPicker()">📷 Insert Image from Library</button>
                <div id="editor-container"></div>
                <input type="hidden" name="content" id="content-hidden">
            </div>
            
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" name="is_published" id="is_published" value="1" <?php echo ($page['is_published'] ?? false) ? 'checked' : ''; ?>>
                    <label for="is_published" style="margin: 0; text-transform: none;">Publish this page</label>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="window.location.href='pages.php'">Cancel</button>
                <button type="submit" class="btn-save">Save Page</button>
            </div>
        </form>
    </div>

    <!-- Media Picker Modal -->
    <div id="mediaPickerModal" class="media-picker-modal">
        <div class="media-picker-content">
            <div class="media-picker-header">
                <h3>Select Image from Media Library</h3>
                <button class="media-picker-close" onclick="closeMediaPicker()">Close</button>
            </div>
            <div id="mediaGrid" class="media-grid">
                <!-- Media items will be loaded here -->
            </div>
        </div>
    </div>

    <script src="../js/quill/quill.min.js"></script>
    <script>
        // Initialize Quill editor
        var quill = new Quill('#editor-container', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'color': [] }, { 'background': [] }],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    [{ 'align': [] }],
                    ['link'],
                    ['clean']
                ]
            },
            placeholder: 'Start writing your page content...'
        });
        
        // Load existing content
        <?php if ($page && !empty($page['content'])): ?>
        quill.root.innerHTML = <?php echo json_encode($page['content']); ?>;
        <?php endif; ?>
        
        // Load media library
        async function loadMediaLibrary() {
            try {
                const response = await fetch('../api/get_media_list.php');
                const data = await response.json();
                
                const mediaGrid = document.getElementById('mediaGrid');
                mediaGrid.innerHTML = '';
                
                if (data.media && data.media.length > 0) {
                    data.media.forEach(item => {
                        const mediaItem = document.createElement('div');
                        mediaItem.className = 'media-item';
                        mediaItem.onclick = () => selectMedia(item);
                        
                        const thumbnailPath = item.thumbnail_path || item.file_path;
                        
                        mediaItem.innerHTML = `
                            <img src="../../${thumbnailPath}" alt="${item.common_name}">
                            <div class="media-item-name">${item.common_name}</div>
                        `;
                        
                        mediaGrid.appendChild(mediaItem);
                    });
                } else {
                    mediaGrid.innerHTML = '<p style="text-align: center; color: var(--text-secondary); padding: 40px;">No images in media library</p>';
                }
            } catch (error) {
                console.error('Error loading media:', error);
                document.getElementById('mediaGrid').innerHTML = '<p style="text-align: center; color: red; padding: 40px;">Error loading media library</p>';
            }
        }
        
        // Open media picker
        function openMediaPicker() {
            document.getElementById('mediaPickerModal').classList.add('active');
            loadMediaLibrary();
        }
        
        // Close media picker
        function closeMediaPicker() {
            document.getElementById('mediaPickerModal').classList.remove('active');
        }
        
        // Select media and insert into editor
        function selectMedia(item) {
            const fullPath = '../../' + item.file_path;
            const range = quill.getSelection(true);
            quill.insertEmbed(range.index, 'image', fullPath);
            quill.setSelection(range.index + 1);
            closeMediaPicker();
        }
        
        // Close modal when clicking outside
        document.getElementById('mediaPickerModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeMediaPicker();
            }
        });
        
        // Form submission
        document.getElementById('pageForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Get content from Quill
            const content = quill.root.innerHTML;
            document.getElementById('content-hidden').value = content;
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('save_page.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    alert('Page saved successfully!');
                    window.location.href = 'pages.php';
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Error saving page: ' + error.message);
            }
        });
    </script>
</body>
</html>
