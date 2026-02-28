<?php
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Logging\ErrorLogger;

requireAuth();

$logger = new ErrorLogger();
$logs = $logger->getRecentLogs(200);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs - AG Photography</title>
    <link rel="stylesheet" href="../css/admin-theme.css">
    <style>
        .logs-container {
            margin: 24px 0;
        }
        
        .log-entry {
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 12px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
        }
        
        .log-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border-subtle);
        }
        
        .log-timestamp {
            color: var(--text-secondary);
        }
        
        .log-component {
            font-weight: 600;
            color: var(--accent-primary);
        }
        
        .log-message {
            color: var(--text-primary);
            margin-bottom: 8px;
        }
        
        .log-context {
            color: var(--text-tertiary);
            font-size: 12px;
        }
        
        .filter-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 24px;
            padding: 16px;
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
        }
        
        .filter-bar select,
        .filter-bar input {
            padding: 8px 12px;
            background: var(--bg-tertiary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            color: var(--text-primary);
            font-size: 13px;
        }
        
        .filter-bar button {
            padding: 8px 16px;
            background: var(--accent-primary);
            border: 1px solid var(--accent-primary);
            border-radius: var(--radius-md);
            color: white;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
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
                <a href="pages.php">Pages</a>
                <a href="logs.php" class="active">Logs</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div style="margin: 32px 0 20px;">
            <h2 style="font-size: 32px; font-weight: 700; letter-spacing: -0.02em; margin-bottom: 8px;">System Logs</h2>
            <p style="color: var(--text-secondary); font-size: 16px;">Recent system activity and errors</p>
        </div>

        <div class="filter-bar">
            <select id="componentFilter">
                <option value="">All Components</option>
                <option value="Authentication">Authentication</option>
                <option value="Upload">Upload</option>
                <option value="FileSystem">FileSystem</option>
                <option value="Database">Database</option>
                <option value="Enrichment">Enrichment</option>
            </select>
            <input type="text" id="searchFilter" placeholder="Search logs...">
            <button onclick="applyFilters()">Filter</button>
            <button onclick="clearFilters()" style="background: var(--bg-tertiary); color: var(--text-primary);">Clear</button>
        </div>

        <div class="logs-container" id="logsContainer">
            <?php if (empty($logs)): ?>
                <div style="padding: 60px 20px; text-align: center; background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: var(--radius-xl);">
                    <div style="font-size: 48px; margin-bottom: 16px;">📋</div>
                    <h3 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">No Logs Yet</h3>
                    <p style="color: var(--text-secondary);">System logs will appear here</p>
                </div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <div class="log-entry" data-component="<?php echo htmlspecialchars($log['component']); ?>">
                        <div class="log-header">
                            <span class="log-component">[<?php echo htmlspecialchars($log['component']); ?>]</span>
                            <span class="log-timestamp"><?php echo htmlspecialchars($log['timestamp']); ?></span>
                        </div>
                        <div class="log-message"><?php echo htmlspecialchars($log['message']); ?></div>
                        <?php if (!empty($log['context'])): ?>
                            <div class="log-context">
                                <?php echo htmlspecialchars(json_encode($log['context'], JSON_PRETTY_PRINT)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function applyFilters() {
            const component = document.getElementById('componentFilter').value;
            const search = document.getElementById('searchFilter').value.toLowerCase();
            const entries = document.querySelectorAll('.log-entry');
            
            entries.forEach(entry => {
                const entryComponent = entry.getAttribute('data-component');
                const entryText = entry.textContent.toLowerCase();
                
                const componentMatch = !component || entryComponent === component;
                const searchMatch = !search || entryText.includes(search);
                
                entry.style.display = (componentMatch && searchMatch) ? 'block' : 'none';
            });
        }
        
        function clearFilters() {
            document.getElementById('componentFilter').value = '';
            document.getElementById('searchFilter').value = '';
            applyFilters();
        }
    </script>
</body>
</html>
