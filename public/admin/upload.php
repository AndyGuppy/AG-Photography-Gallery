<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

// Require authentication
requireAuth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Media - AG Photography</title>
    <link rel="stylesheet" href="../css/admin-theme.css">
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="header-brand"><img src="../images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>
            <nav>
                <a href="index.php">Dashboard</a>
                <a href="upload.php" class="active">Upload</a>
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
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Upload Media</h2>
            <p style="color: var(--text-secondary); font-size: 16px;">Upload images and videos to your gallery</p>
        </div>

        <div class="upload-section">
            <form id="uploadForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="commonName">Common Name *</label>
                    <input type="text" id="commonName" name="commonName" required 
                           placeholder="e.g., London Bridge, Edinburgh Castle">
                </div>

                <div class="form-group">
                    <label>Select File</label>
                    <div class="drop-zone" id="dropZone">
                        <div class="drop-zone-icon">📁</div>
                        <div class="drop-zone-text">
                            Drag and drop your image or video here<br>
                            or click to browse
                        </div>
                    </div>
                    <input type="file" id="fileInput" name="file" accept="image/*,video/*,.nef,.cr2,.arw,.dng,.raf,.orf,.mp4,.mov,.avi,.webm" multiple style="display: none;">
                    
                    <div class="file-preview" id="filePreview">
                        <img id="previewImage" src="" alt="Preview">
                        <div class="file-info" id="fileInfo"></div>
                    </div>
                </div>

                <button type="submit" class="btn" id="uploadBtn">Upload</button>
            </form>

            <div class="progress-container" id="progressContainer">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill">0%</div>
                </div>
            </div>

            <div class="result-container" id="resultContainer"></div>
        </div>
    </div>

    <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const uploadForm = document.getElementById('uploadForm');
        const uploadBtn = document.getElementById('uploadBtn');
        const progressContainer = document.getElementById('progressContainer');
        const progressFill = document.getElementById('progressFill');
        const resultContainer = document.getElementById('resultContainer');
        const filePreview = document.getElementById('filePreview');
        const previewImage = document.getElementById('previewImage');
        const fileInfo = document.getElementById('fileInfo');

        // Click to browse
        dropZone.addEventListener('click', () => {
            fileInput.click();
        });

        // Drag and drop handlers
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('drag-over');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                showFilePreview(files[0]);
            }
        });

        // File selection handler
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                showFilePreview(e.target.files[0]);
            }
        });

        // Show file preview
        function showFilePreview(file) {
            const reader = new FileReader();
            
            reader.onload = (e) => {
                if (file.type.startsWith('image/')) {
                    previewImage.src = e.target.result;
                    previewImage.style.display = 'block';
                    filePreview.style.display = 'block';
                } else if (file.type.startsWith('video/')) {
                    // For videos, just show file info without preview
                    previewImage.style.display = 'none';
                    filePreview.style.display = 'block';
                }
            };
            
            if (file.type.startsWith('image/')) {
                reader.readAsDataURL(file);
            }
            
            const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
            const fileCount = fileInput.files.length;
            if (fileCount > 1) {
                fileInfo.textContent = fileCount + ' files selected';
            } else {
                const fileType = file.type.startsWith('video/') ? '🎥 Video' : '🖼️ Image';
                fileInfo.textContent = `${fileType}: ${file.name} (${sizeMB} MB)`;
            }
        }

        // Form submission
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const commonName = document.getElementById('commonName').value;
            const files = fileInput.files;
            
            if (files.length === 0) {
                showResult('Please select at least one file', 'error');
                return;
            }
            
            if (!commonName.trim()) {
                showResult('Please enter a common name', 'error');
                return;
            }
            
            // Disable upload button
            uploadBtn.disabled = true;
            progressContainer.style.display = 'block';
            resultContainer.style.display = 'none';
            
            // Upload files sequentially
            let successCount = 0;
            let failCount = 0;
            
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                
                try {
                    updateProgress(0);
                    progressFill.textContent = `Uploading ${i + 1}/${files.length}: ${file.name}`;
                    
                    const result = await uploadFile(file, commonName);
                    
                    if (result.success) {
                        successCount++;
                    } else {
                        failCount++;
                        console.error(`Failed to upload ${file.name}:`, result.error);
                    }
                } catch (error) {
                    failCount++;
                    console.error(`Error uploading ${file.name}:`, error);
                }
            }
            
            // Show final result
            if (successCount > 0 && failCount === 0) {
                showResult(`Successfully uploaded ${successCount} file(s)!`, 'success');
                uploadForm.reset();
                filePreview.style.display = 'none';
            } else if (successCount > 0 && failCount > 0) {
                showResult(`Uploaded ${successCount} file(s), ${failCount} failed. Check console for details.`, 'error');
            } else {
                showResult(`All uploads failed. Check console for details.`, 'error');
            }
            
            uploadBtn.disabled = false;
            progressContainer.style.display = 'none';
        });
        
        // Upload single file
        function uploadFile(file, commonName) {
            return new Promise((resolve, reject) => {
                const formData = new FormData();
                formData.append('file', file);
                formData.append('commonName', commonName);
                
                const xhr = new XMLHttpRequest();
                
                // Progress handler
                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) {
                        const percent = Math.round((e.loaded / e.total) * 100);
                        updateProgress(percent);
                    }
                });
                
                // Completion handler
                xhr.addEventListener('load', () => {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            resolve(response);
                        } catch (e) {
                            console.error('Server response:', xhr.responseText);
                            resolve({ success: false, error: 'Invalid server response' });
                        }
                    } else {
                        resolve({ success: false, error: 'Server error (Status: ' + xhr.status + ')' });
                    }
                });
                
                // Error handler
                xhr.addEventListener('error', () => {
                    resolve({ success: false, error: 'Network error' });
                });
                
                // Send request
                xhr.open('POST', 'upload_handler.php', true);
                xhr.send(formData);
            });
        }

        function updateProgress(percent) {
            progressFill.style.width = percent + '%';
            progressFill.textContent = percent + '%';
        }

        function showResult(message, type, data = null) {
            resultContainer.className = 'result-container result-' + type;
            
            let html = '<strong>' + message + '</strong>';
            
            if (data && data.sharpness) {
                html += `
                    <div class="sharpness-result">
                        <div>Sharpness Analysis:</div>
                        <div class="sharpness-score">${data.sharpness.score.toFixed(1)}/100</div>
                        <div>Quality: ${data.sharpness.quality}</div>
                        ${data.sharpness.sharpened ? '<div>✓ Sharpening applied</div>' : ''}
                    </div>
                `;
            }
            
            if (data && data.mediaId) {
                html += `<div style="margin-top: 10px;">
                    <a href="edit.php?id=${data.mediaId}" style="color: #a8dadc;">View/Edit Media →</a>
                </div>`;
            }
            
            resultContainer.innerHTML = html;
            resultContainer.style.display = 'block';
        }
    </script>
</body>
</html>
