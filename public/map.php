<?php
require_once __DIR__ . '/../config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();

// Get all media with GPS coordinates
$stmt = $db->prepare("
    SELECT m.id, m.common_name, m.thumbnail_path, m.file_path,
           e.gps_latitude, e.gps_longitude
    FROM media m
    INNER JOIN exif_data e ON m.id = e.media_id
    WHERE e.gps_latitude IS NOT NULL 
      AND e.gps_longitude IS NOT NULL
      AND e.gps_latitude BETWEEN 49.9 AND 60.9
      AND e.gps_longitude BETWEEN -8.2 AND 1.8
");
$stmt->execute();
$geotaggedMedia = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Map - AG Photography</title>
    <link rel="stylesheet" href="css/dark-theme.css">
    <link rel="stylesheet" href="js/leaflet/leaflet.css" />
    <link rel="stylesheet" href="js/markercluster/MarkerCluster.css" />
    <link rel="stylesheet" href="js/markercluster/MarkerCluster.Default.css" />
    <style>
        #map {
            width: 100%;
            height: calc(100vh - 200px);
            min-height: 600px;
            border-radius: var(--radius-xl);
            border: 1px solid var(--border-subtle);
            margin: 24px 0;
        }
        
        .leaflet-popup-content-wrapper {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border-radius: var(--radius-md);
            border: 1px solid var(--border-subtle);
        }
        
        .leaflet-popup-tip {
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
        }
        
        .popup-content {
            padding: 8px;
            text-align: center;
        }
        
        .popup-content img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: var(--radius-md);
            margin-bottom: 8px;
        }
        
        .popup-content h4 {
            margin: 8px 0 4px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .popup-content a {
            display: inline-block;
            margin-top: 8px;
            padding: 6px 12px;
            background: var(--accent-primary);
            color: white;
            text-decoration: none;
            border-radius: var(--radius-sm);
            font-size: 12px;
            font-weight: 600;
            transition: background 0.2s ease;
        }
        
        .popup-content a:hover {
            background: var(--accent-hover);
        }
        
        .map-stats {
            display: flex;
            gap: 16px;
            margin-bottom: 16px;
            padding: 16px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
        }
        
        .stat-item {
            flex: 1;
            text-align: center;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--accent-primary);
            margin-bottom: 4px;
        }
        
        .stat-label {
            font-size: 13px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        /* Dark theme for Leaflet controls */
        .leaflet-control-zoom a {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border-color: var(--border-subtle);
        }
        
        .leaflet-control-zoom a:hover {
            background: var(--bg-elevated);
        }
        
        .leaflet-bar {
            border: 1px solid var(--border-subtle);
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
                <a href="map.php" class="active">Map</a>
                <a href="admin/login.php">Admin</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 32px 0 20px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">Explore the Map</h2>
            <p style="color: var(--text-secondary); font-size: 16px;">Discover where our images were captured across the UK</p>
        </div>

        <div class="map-stats">
            <div class="stat-item">
                <div class="stat-value"><?php echo count($geotaggedMedia); ?></div>
                <div class="stat-label">Geotagged Images</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">UK</div>
                <div class="stat-label">Coverage Area</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">
                    <?php 
                    $uniqueLocations = [];
                    foreach ($geotaggedMedia as $item) {
                        $key = round($item['gps_latitude'], 3) . ',' . round($item['gps_longitude'], 3);
                        $uniqueLocations[$key] = true;
                    }
                    echo count($uniqueLocations);
                    ?>
                </div>
                <div class="stat-label">Unique Locations</div>
            </div>
        </div>

        <?php if (empty($geotaggedMedia)): ?>
            <div style="padding: 60px 20px; text-align: center; background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: var(--radius-xl);">
                <div style="font-size: 48px; margin-bottom: 16px;">🗺️</div>
                <h3 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">No Geotagged Images Yet</h3>
                <p style="color: var(--text-secondary); margin-bottom: 24px;">Check back soon for images with location data</p>
                <a href="gallery.php" class="btn">View Gallery</a>
            </div>
        <?php else: ?>
            <div id="map"></div>
        <?php endif; ?>
    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> AG Photography. All rights reserved.</p>
        </div>
    </footer>

    <script src="js/leaflet/leaflet.js"></script>
    <script src="js/markercluster/leaflet.markercluster.js"></script>
    <script>
        <?php if (!empty($geotaggedMedia)): ?>
        // Initialize map centered on UK
        const map = L.map('map').setView([54.5, -4.0], 6);

        // Add dark tile layer
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
            subdomains: 'abcd',
            maxZoom: 19
        }).addTo(map);

        // Set UK bounds
        const ukBounds = L.latLngBounds(
            L.latLng(49.9, -8.2),  // Southwest
            L.latLng(60.9, 1.8)    // Northeast
        );
        map.setMaxBounds(ukBounds);
        map.on('drag', function() {
            map.panInsideBounds(ukBounds, { animate: false });
        });

        // Create marker cluster group
        const markers = L.markerClusterGroup({
            maxClusterRadius: 50,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true
        });

        // Add markers for each geotagged image
        const mediaData = <?php echo json_encode($geotaggedMedia); ?>;
        const bounds = [];

        mediaData.forEach(item => {
            const lat = parseFloat(item.gps_latitude);
            const lon = parseFloat(item.gps_longitude);
            
            if (isNaN(lat) || isNaN(lon)) return;
            
            bounds.push([lat, lon]);
            
            const thumbnailPath = item.thumbnail_path || item.file_path;
            const popupContent = `
                <div class="popup-content">
                    <img src="../${thumbnailPath}" alt="${item.common_name}">
                    <h4>${item.common_name}</h4>
                    <a href="media.php?id=${item.id}">View Details</a>
                </div>
            `;
            
            const marker = L.marker([lat, lon])
                .bindPopup(popupContent);
            
            markers.addLayer(marker);
        });

        map.addLayer(markers);

        // Fit map to show all markers
        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [50, 50] });
        }
        <?php endif; ?>
    </script>
    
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
