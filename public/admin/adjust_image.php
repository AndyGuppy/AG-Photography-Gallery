<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;

requireAuth();

$db = Connection::getInstance();
$metadataDb = new MetadataDatabase($db);
$mediaId = $_GET['id'] ?? null;

if (!$mediaId) {
    header('Location: media.php');
    exit;
}

// Get media record
$media = $metadataDb->getMediaById($mediaId);
if (!$media) {
    header('Location: media.php');
    exit;
}

// Get current adjustment data
$adjustmentData = $metadataDb->getAdjustmentData($mediaId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adjust <?php echo htmlspecialchars($media->commonName); ?> - AG Photography</title>
    <link rel="stylesheet" href="../css/admin-theme.css">
    <style>
        .adjustment-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 24px;
            margin: 40px 0;
        }
        
        .preview-container {
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
            padding: 24px;
        }
        
        .preview-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 600px;
            position: relative;
        }
        
        .preview-wrapper img {
            max-width: 100%;
            max-height: 70vh;
            border-radius: var(--radius-md);
        }
        
        .preview-loading {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        .comparison-toggle {
            display: flex;
            gap: 12px;
            margin-top: 16px;
            padding: 12px;
            background: var(--bg-tertiary);
            border-radius: var(--radius-md);
        }
        
        .comparison-toggle button {
            flex: 1;
            padding: 10px;
            background: var(--bg-elevated);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .comparison-toggle button.active {
            background: var(--accent-primary);
            border-color: var(--accent-primary);
            color: white;
        }
        
        .controls-panel {
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
            padding: 24px;
        }
        
        .control-section {
            margin-bottom: 24px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--border-subtle);
        }
        
        .control-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .control-section h3 {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 16px;
        }
        
        .slider-control {
            margin-bottom: 16px;
        }
        
        .slider-control:last-child {
            margin-bottom: 0;
        }
        
        .slider-control label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 13px;
            color: var(--text-secondary);
        }
        
        .slider-control input[type="range"] {
            width: 100%;
            height: 6px;
            background: var(--bg-tertiary);
            border-radius: 3px;
            outline: none;
            -webkit-appearance: none;
        }
        
        .slider-control input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 16px;
            height: 16px;
            background: var(--accent-primary);
            border-radius: 50%;
            cursor: pointer;
        }
        
        .slider-control input[type="range"]::-moz-range-thumb {
            width: 16px;
            height: 16px;
            background: var(--accent-primary);
            border-radius: 50%;
            cursor: pointer;
            border: none;
        }
        
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .action-buttons button {
            width: 100%;
            padding: 12px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .action-buttons button:hover {
            background: var(--bg-elevated);
            border-color: var(--border-medium);
        }
        
        .action-buttons button.primary {
            background: var(--accent-primary);
            border-color: var(--accent-primary);
            color: white;
        }
        
        .action-buttons button.primary:hover {
            background: var(--accent-hover);
            border-color: var(--accent-hover);
        }
        
        @media (max-width: 1024px) {
            .adjustment-layout {
                grid-template-columns: 1fr;
            }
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
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <a href="edit.php?id=<?php echo urlencode($mediaId); ?>" class="back-link">← Back to Editor</a>

        <div style="margin: 32px 0 20px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Adjust Image</h2>
            <p style="color: var(--text-secondary); font-size: 16px;"><?php echo htmlspecialchars($media->commonName); ?></p>
        </div>

        <div class="adjustment-layout">
            <!-- Preview Container -->
            <div class="preview-container">
                <div class="preview-wrapper">
                    <img id="previewImage" src="../serve_image.php?id=<?php echo urlencode($mediaId); ?>&size=full" alt="Preview">
                    <div id="loadingIndicator" class="preview-loading" style="display: none;">Generating preview...</div>
                </div>
                
                <div class="comparison-toggle">
                    <button id="originalBtn" class="active" onclick="showOriginal()">Original</button>
                    <button id="adjustedBtn" onclick="showAdjusted()">Adjusted</button>
                </div>
            </div>

            <!-- Controls Panel -->
            <div class="controls-panel">
                <div class="control-section">
                    <h3>Adjustments</h3>
                    
                    <div class="slider-control">
                        <label>
                            <span>Contrast</span>
                            <span id="contrastValue"><?php echo $adjustmentData['contrast_value'] ?? 0; ?></span>
                        </label>
                        <input type="range" id="contrast" min="-100" max="100" value="<?php echo $adjustmentData['contrast_value'] ?? 0; ?>" oninput="updateAdjustments()">
                    </div>
                    
                    <div class="slider-control">
                        <label>
                            <span>Brightness</span>
                            <span id="brightnessValue"><?php echo $adjustmentData['brightness_value'] ?? 0; ?></span>
                        </label>
                        <input type="range" id="brightness" min="-100" max="100" value="<?php echo $adjustmentData['brightness_value'] ?? 0; ?>" oninput="updateAdjustments()">
                    </div>
                    
                    <div class="slider-control">
                        <label>
                            <span>Saturation</span>
                            <span id="saturationValue"><?php echo $adjustmentData['saturation_value'] ?? 0; ?></span>
                        </label>
                        <input type="range" id="saturation" min="-100" max="100" value="<?php echo $adjustmentData['saturation_value'] ?? 0; ?>" oninput="updateAdjustments()">
                    </div>
                    
                    <div class="slider-control">
                        <label>
                            <span>Gamma</span>
                            <span id="gammaValue"><?php echo $adjustmentData['gamma_value'] ?? 1.0; ?></span>
                        </label>
                        <input type="range" id="gamma" min="0.1" max="3.0" step="0.1" value="<?php echo $adjustmentData['gamma_value'] ?? 1.0; ?>" oninput="updateAdjustments()">
                    </div>
                    
                    <div class="slider-control">
                        <label>
                            <span>Sharpness</span>
                            <span id="sharpnessValue"><?php echo $adjustmentData['sharpness_value'] ?? 0; ?></span>
                        </label>
                        <input type="range" id="sharpness" min="0" max="100" value="<?php echo $adjustmentData['sharpness_value'] ?? 0; ?>" oninput="updateAdjustments()">
                    </div>
                </div>

                <div class="control-section">
                    <h3>Actions</h3>
                    <div class="action-buttons">
                        <button onclick="resetToAutomatic()">Reset to Automatic</button>
                        <button onclick="resetToOriginal()">Reset to Original</button>
                        <button class="primary" onclick="saveAdjustments()">Save Adjustments</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const mediaId = '<?php echo $mediaId; ?>';
        const originalPath = '../serve_image.php?id=<?php echo urlencode($mediaId); ?>&size=full';
        let previewTimeout = null;
        let currentView = 'original';
        let adjustedPreviewPath = null;

        // Update adjustment values display
        function updateAdjustments() {
            document.getElementById('contrastValue').textContent = document.getElementById('contrast').value;
            document.getElementById('brightnessValue').textContent = document.getElementById('brightness').value;
            document.getElementById('saturationValue').textContent = document.getElementById('saturation').value;
            document.getElementById('gammaValue').textContent = document.getElementById('gamma').value;
            document.getElementById('sharpnessValue').textContent = document.getElementById('sharpness').value;
            
            // Debounce preview generation
            clearTimeout(previewTimeout);
            previewTimeout = setTimeout(generatePreview, 500);
        }

        // Generate preview
        async function generatePreview() {
            const formData = new FormData();
            formData.append('mediaId', mediaId);
            formData.append('contrast', document.getElementById('contrast').value);
            formData.append('brightness', document.getElementById('brightness').value);
            formData.append('saturation', document.getElementById('saturation').value);
            formData.append('gamma', document.getElementById('gamma').value);
            formData.append('sharpness', document.getElementById('sharpness').value);
            
            document.getElementById('loadingIndicator').style.display = 'block';
            
            try {
                const response = await fetch('generate_preview.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    adjustedPreviewPath = data.previewPath;
                    if (currentView === 'adjusted') {
                        document.getElementById('previewImage').src = adjustedPreviewPath + '?t=' + Date.now();
                    }
                } else {
                    console.error('Preview generation failed:', data.error);
                }
            } catch (error) {
                console.error('Error generating preview:', error);
            } finally {
                document.getElementById('loadingIndicator').style.display = 'none';
            }
        }

        // Show original
        function showOriginal() {
            currentView = 'original';
            document.getElementById('previewImage').src = originalPath;
            document.getElementById('originalBtn').classList.add('active');
            document.getElementById('adjustedBtn').classList.remove('active');
        }

        // Show adjusted
        function showAdjusted() {
            currentView = 'adjusted';
            if (adjustedPreviewPath) {
                document.getElementById('previewImage').src = adjustedPreviewPath + '?t=' + Date.now();
            } else {
                generatePreview();
            }
            document.getElementById('originalBtn').classList.remove('active');
            document.getElementById('adjustedBtn').classList.add('active');
        }

        // Reset to automatic defaults
        async function resetToAutomatic() {
            if (!confirm('Reset all adjustments to automatic defaults?')) return;
            
            try {
                const response = await fetch('reset_adjustments.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'mediaId=' + mediaId + '&type=automatic'
                });
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Error resetting adjustments: ' + error.message);
            }
        }

        // Reset to original
        async function resetToOriginal() {
            if (!confirm('Reset all adjustments to original image (no adjustments)?')) return;
            
            try {
                const response = await fetch('reset_adjustments.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'mediaId=' + mediaId + '&type=original'
                });
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Error resetting adjustments: ' + error.message);
            }
        }

        // Save adjustments
        async function saveAdjustments() {
            const formData = new FormData();
            formData.append('mediaId', mediaId);
            formData.append('contrast', document.getElementById('contrast').value);
            formData.append('brightness', document.getElementById('brightness').value);
            formData.append('saturation', document.getElementById('saturation').value);
            formData.append('gamma', document.getElementById('gamma').value);
            formData.append('sharpness', document.getElementById('sharpness').value);
            
            try {
                const response = await fetch('save_adjustments.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    alert('Adjustments saved successfully!');
                    window.location.href = 'edit.php?id=' + mediaId;
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (error) {
                alert('Error saving adjustments: ' + error.message);
            }
        }

        // Generate initial preview
        generatePreview();
    </script>
</body>
</html>
