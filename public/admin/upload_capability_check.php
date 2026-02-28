<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

requireAuth();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Upload Capability Check</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; max-width: 800px; margin: 0 auto; }
        .capability { padding: 15px; margin: 10px 0; border-radius: 5px; }
        .enabled { background: #d4edda; color: #155724; }
        .disabled { background: #fff3cd; color: #856404; }
        .critical { background: #f8d7da; color: #721c24; }
        h2 { color: #333; }
        .status { font-weight: bold; }
        .note { font-style: italic; margin-top: 10px; font-size: 14px; }
        .action-btn { background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px; }
        .action-btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h2>📋 Upload System Capability Check</h2>
        
        <?php
        $gdEnabled = extension_loaded('gd');
        $exifEnabled = extension_loaded('exif');
        $imagickEnabled = extension_loaded('imagick');
        $curlEnabled = extension_loaded('curl');
        $pdoEnabled = extension_loaded('pdo');
        
        $canUpload = $pdoEnabled;
        $canThumbnail = $gdEnabled;
        $canSharpness = $gdEnabled || $imagickEnabled;
        $canExif = $exifEnabled;
        $canEnrich = $curlEnabled;
        ?>
        
        <div class="capability <?php echo $canUpload ? 'enabled' : 'critical'; ?>">
            <div class="status">
                <?php echo $canUpload ? '✓' : '✗'; ?> Basic Upload: 
                <?php echo $canUpload ? 'ENABLED' : 'DISABLED'; ?>
            </div>
            <div class="note">
                <?php if ($canUpload): ?>
                    You can upload images and store them in the database.
                <?php else: ?>
                    CRITICAL: PDO extension required for database operations.
                <?php endif; ?>
            </div>
        </div>
        
        <div class="capability <?php echo $canThumbnail ? 'enabled' : 'disabled'; ?>">
            <div class="status">
                <?php echo $canThumbnail ? '✓' : '✗'; ?> Thumbnail Generation: 
                <?php echo $canThumbnail ? 'ENABLED' : 'DISABLED'; ?>
            </div>
            <div class="note">
                <?php if ($canThumbnail): ?>
                    Thumbnails will be generated for gallery views.
                <?php else: ?>
                    Original images will be used instead of thumbnails. Enable GD extension for thumbnails.
                <?php endif; ?>
            </div>
        </div>
        
        <div class="capability <?php echo $canSharpness ? 'enabled' : 'disabled'; ?>">
            <div class="status">
                <?php echo $canSharpness ? '✓' : '✗'; ?> Sharpness Analysis: 
                <?php echo $canSharpness ? 'ENABLED' : 'DISABLED'; ?>
            </div>
            <div class="note">
                <?php if ($canSharpness): ?>
                    Images will be analyzed for sharpness and enhanced if needed.
                    <?php if ($gdEnabled): ?>
                        (Using GD extension)
                    <?php else: ?>
                        (Using ImageMagick extension)
                    <?php endif; ?>
                <?php else: ?>
                    Sharpness analysis will be skipped. Enable GD or ImageMagick extension.
                <?php endif; ?>
            </div>
        </div>
        
        <div class="capability <?php echo $canExif ? 'enabled' : 'disabled'; ?>">
            <div class="status">
                <?php echo $canExif ? '✓' : '✗'; ?> EXIF Data Extraction: 
                <?php echo $canExif ? 'ENABLED' : 'DISABLED'; ?>
            </div>
            <div class="note">
                <?php if ($canExif): ?>
                    Camera settings, GPS coordinates, and timestamps will be extracted.
                <?php else: ?>
                    EXIF data extraction will be skipped. Enable EXIF extension for metadata.
                <?php endif; ?>
            </div>
        </div>
        
        <div class="capability <?php echo $canEnrich ? 'enabled' : 'disabled'; ?>">
            <div class="status">
                <?php echo $canEnrich ? '✓' : '✗'; ?> Web Enrichment: 
                <?php echo $canEnrich ? 'ENABLED' : 'DISABLED'; ?>
            </div>
            <div class="note">
                <?php if ($canEnrich): ?>
                    Location data will be enriched from Wikipedia and Geonames.
                <?php else: ?>
                    Web enrichment will be skipped. Enable CURL extension for API calls.
                <?php endif; ?>
            </div>
        </div>
        
        <hr style="margin: 30px 0;">
        
        <h3>Summary</h3>
        <?php if ($canUpload): ?>
            <p style="color: #155724; font-weight: bold;">
                ✓ Your system can upload images!
            </p>
            <?php if (!$gdEnabled): ?>
                <p style="color: #856404;">
                    ⚠ For full functionality, enable the GD extension in php.ini
                </p>
            <?php endif; ?>
        <?php else: ?>
            <p style="color: #721c24; font-weight: bold;">
                ✗ Upload system is not functional. Enable PDO extension.
            </p>
        <?php endif; ?>
        
        <a href="check_php_extensions.php" class="action-btn">View Extension Details</a>
        <?php if ($canUpload): ?>
            <a href="upload.php" class="action-btn" style="background: #28a745;">Try Upload</a>
        <?php endif; ?>
        <a href="index.php" class="action-btn" style="background: #6c757d;">Back to Dashboard</a>
    </div>
</body>
</html>
