<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

$mediaId = $_GET['id'] ?? null;
if (!$mediaId) {
    header('Location: gallery.php');
    exit;
}

// Get media with all metadata
$stmt = $db->prepare("
    SELECT m.*, 
           e.camera_make, e.camera_model, e.software, e.iso, e.exposure_time, e.f_number, 
           e.exposure_program, e.focal_length, e.focal_length_35mm, e.digital_zoom_ratio,
           e.exposure_mode, e.white_balance, e.focus_mode, e.date_taken, 
           e.gps_latitude, e.gps_longitude,
           en.description, en.latin_name, en.uk_distribution, en.similar_species,
           en.sexual_differences, en.breeding_season, en.habitat, en.location, en.historical_info,
           s.sharpness_score, s.quality_rating
    FROM media m
    LEFT JOIN exif_data e ON m.id = e.media_id
    LEFT JOIN enrichment_data en ON m.id = en.media_id
    LEFT JOIN sharpness_analysis s ON m.id = s.media_id
    WHERE m.id = ?
");
$stmt->execute([$mediaId]);
$media = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$media) {
    header('Location: gallery.php');
    exit;
}

// Determine which version to display
$displayPath = $media['file_path'];
if ($media['use_adjusted'] && $media['adjusted_path']) {
    $displayPath = $media['adjusted_path'];
} elseif ($media['use_sharpened'] && $media['sharpened_path']) {
    $displayPath = $media['sharpened_path'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($media['common_name']); ?> - AG Photography</title>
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
                <a href="admin/login.php">Admin</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <a href="gallery.php" class="back-link">← Back to Gallery</a>
        
        <div class="media-container">
            <div class="media-main">
                <div class="media-display">
                    <?php if ($media['media_type'] === 'video'): ?>
                        <video controls style="max-width: 100%; max-height: 80vh; width: 100%; height: auto;">
                            <source src="serve_image.php?id=<?php echo urlencode($mediaId); ?>&size=full" type="video/<?php echo htmlspecialchars($media['original_format']); ?>">
                            Your browser does not support the video tag.
                        </video>
                    <?php else: ?>
                        <img src="serve_image.php?id=<?php echo urlencode($mediaId); ?>&size=full" 
                             alt="<?php echo htmlspecialchars($media['common_name']); ?>">
                    <?php endif; ?>
                </div>

                <!-- EXIF Data below image in 2-column format -->
                <?php if ($media['camera_make'] || $media['camera_model'] || $media['iso'] || $media['exposure_time'] || $media['f_number'] || $media['focal_length'] || $media['date_taken']): ?>
                    <div class="exif-data">
                        <h3>Technical Information</h3>
                        <div class="exif-grid">
                            <?php if ($media['camera_make']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Make</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['camera_make']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['camera_model']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Model</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['camera_model']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['software']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Software</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['software']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['date_taken']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">DateTime</span>
                                    <span class="exif-value"><?php echo date('Y:m:d H:i:s', strtotime($media['date_taken'])); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['f_number']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">FNumber</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['f_number']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['exposure_program']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Exposure Program</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['exposure_program']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['iso']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">ISO Speed</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['iso']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['focal_length']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Focal Length</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['focal_length']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['focal_length_35mm']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Focal Length (35mm)</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['focal_length_35mm']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['digital_zoom_ratio']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Digital Zoom</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['digital_zoom_ratio']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['exposure_mode']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Exposure Mode</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['exposure_mode']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['white_balance']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">White Balance</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['white_balance']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['exposure_time']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Exposure Time</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['exposure_time']); ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['sharpness_score']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Image Quality</span>
                                    <span class="exif-value"><?php echo ucfirst($media['quality_rating']); ?> (<?php echo number_format($media['sharpness_score'], 1); ?>/100)</span>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['focus_mode']): ?>
                                <div class="exif-item">
                                    <span class="exif-label">Focus Mode</span>
                                    <span class="exif-value"><?php echo htmlspecialchars($media['focus_mode']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="media-sidebar">
                <h2 class="media-title"><?php echo htmlspecialchars($media['common_name']); ?></h2>

                <?php if ($media['description'] || $media['latin_name'] || $media['uk_distribution'] || $media['similar_species'] || $media['breeding_season'] || $media['habitat']): ?>
                    <div class="metadata-section">
                        <h3>Species Information</h3>
                        
                        <?php if ($media['latin_name']): ?>
                            <p class="species-latin-name"><em><?php echo htmlspecialchars($media['latin_name']); ?></em></p>
                        <?php endif; ?>
                        
                        <?php if ($media['description']): ?>
                            <div class="species-description">
                                <?php echo nl2br(htmlspecialchars($media['description'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="species-details">
                            <?php if ($media['uk_distribution']): ?>
                                <p><strong>UK Distribution:</strong> <?php echo nl2br(htmlspecialchars($media['uk_distribution'])); ?></p>
                            <?php endif; ?>
                            
                            <?php if ($media['habitat']): ?>
                                <p><strong>Habitat:</strong> <?php echo nl2br(htmlspecialchars($media['habitat'])); ?></p>
                            <?php endif; ?>
                            
                            <?php if ($media['similar_species']): ?>
                                <p><strong>Similar Species:</strong> <?php echo nl2br(htmlspecialchars($media['similar_species'])); ?></p>
                            <?php endif; ?>
                            
                            <?php if ($media['breeding_season']): ?>
                                <p><strong>Breeding Season:</strong> <?php echo htmlspecialchars($media['breeding_season']); ?></p>
                            <?php endif; ?>
                            
                            <?php if ($media['sexual_differences']): ?>
                                <p><strong>Sexual Differences:</strong> <?php echo nl2br(htmlspecialchars($media['sexual_differences'])); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($media['location']): ?>
                    <div class="metadata-section">
                        <h3>Location</h3>
                        <p><?php echo htmlspecialchars($media['location']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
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
