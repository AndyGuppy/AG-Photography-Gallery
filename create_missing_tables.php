<?php
/**
 * Create Missing Tables
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    echo "Database connected\n\n";
    
    // Check which tables exist
    $stmt = $db->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Existing tables:\n";
    foreach ($existingTables as $table) {
        echo "  - $table\n";
    }
    echo "\n";
    
    // List of required tables
    $requiredTables = [
        'admin_user',
        'media',
        'exif_data',
        'sharpness_analysis',
        'adjustment_data',
        'enrichment_data',
        'audit_log',
        'enrichment_cache',
        'pages',
        'blog_posts',
        'blog_categories',
        'blog_post_categories',
        'blog_tags',
        'blog_post_tags',
        'sessions'
    ];
    
    $missingTables = array_diff($requiredTables, $existingTables);
    
    if (empty($missingTables)) {
        echo "✓ All required tables exist!\n";
        exit(0);
    }
    
    echo "Missing tables:\n";
    foreach ($missingTables as $table) {
        echo "  - $table\n";
    }
    echo "\n";
    
    // Create missing tables
    echo "Creating missing tables...\n\n";
    
    if (in_array('pages', $missingTables)) {
        echo "Creating 'pages' table...\n";
        $db->exec("
            CREATE TABLE IF NOT EXISTS pages (
                id INT PRIMARY KEY AUTO_INCREMENT,
                slug VARCHAR(100) UNIQUE NOT NULL,
                title VARCHAR(255) NOT NULL,
                content TEXT,
                page_type ENUM('static', 'dynamic') DEFAULT 'static',
                is_published BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_slug (slug),
                INDEX idx_published (is_published)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created 'pages' table\n";
    }
    
    if (in_array('blog_posts', $missingTables)) {
        echo "Creating 'blog_posts' table...\n";
        $db->exec("
            CREATE TABLE IF NOT EXISTS blog_posts (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) UNIQUE NOT NULL,
                content TEXT,
                excerpt TEXT,
                featured_media_id CHAR(36),
                is_published BOOLEAN DEFAULT FALSE,
                published_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (featured_media_id) REFERENCES media(id) ON DELETE SET NULL,
                INDEX idx_published (is_published, published_at),
                INDEX idx_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created 'blog_posts' table\n";
    }
    
    if (in_array('blog_categories', $missingTables)) {
        echo "Creating 'blog_categories' table...\n";
        $db->exec("
            CREATE TABLE IF NOT EXISTS blog_categories (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) UNIQUE NOT NULL,
                slug VARCHAR(100) UNIQUE NOT NULL,
                description TEXT,
                INDEX idx_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created 'blog_categories' table\n";
    }
    
    if (in_array('blog_post_categories', $missingTables)) {
        echo "Creating 'blog_post_categories' table...\n";
        $db->exec("
            CREATE TABLE IF NOT EXISTS blog_post_categories (
                post_id INT NOT NULL,
                category_id INT NOT NULL,
                PRIMARY KEY (post_id, category_id),
                FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
                FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created 'blog_post_categories' table\n";
    }
    
    if (in_array('blog_tags', $missingTables)) {
        echo "Creating 'blog_tags' table...\n";
        $db->exec("
            CREATE TABLE IF NOT EXISTS blog_tags (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) UNIQUE NOT NULL,
                slug VARCHAR(100) UNIQUE NOT NULL,
                INDEX idx_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created 'blog_tags' table\n";
    }
    
    if (in_array('blog_post_tags', $missingTables)) {
        echo "Creating 'blog_post_tags' table...\n";
        $db->exec("
            CREATE TABLE IF NOT EXISTS blog_post_tags (
                post_id INT NOT NULL,
                tag_id INT NOT NULL,
                PRIMARY KEY (post_id, tag_id),
                FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
                FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created 'blog_post_tags' table\n";
    }
    
    if (in_array('sessions', $missingTables)) {
        echo "Creating 'sessions' table...\n";
        $db->exec("
            CREATE TABLE IF NOT EXISTS sessions (
                id VARCHAR(128) PRIMARY KEY,
                user_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                ip_address VARCHAR(45),
                user_agent VARCHAR(255),
                FOREIGN KEY (user_id) REFERENCES admin_user(id) ON DELETE CASCADE,
                INDEX idx_user_id (user_id),
                INDEX idx_last_activity (last_activity)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        echo "✓ Created 'sessions' table\n";
    }
    
    echo "\n✓ All missing tables created successfully!\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
