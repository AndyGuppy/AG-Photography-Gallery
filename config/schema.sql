-- Image Gallery CMS Database Schema
-- MySQL 8.0+ / MariaDB 10.5+

-- Create database (run separately if needed)
-- CREATE DATABASE IF NOT EXISTS image_gallery_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE image_gallery_cms;

-- Admin user table (single user)
CREATE TABLE IF NOT EXISTS admin_user (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_password_change TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Media items (images and videos)
CREATE TABLE IF NOT EXISTS media (
    id CHAR(36) PRIMARY KEY,  -- UUID
    common_name VARCHAR(255) NOT NULL,
    media_type ENUM('image', 'video') NOT NULL,
    original_format VARCHAR(20) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    thumbnail_path VARCHAR(500) NOT NULL,
    sharpened_path VARCHAR(500),
    adjusted_path VARCHAR(500),
    use_sharpened BOOLEAN DEFAULT FALSE,
    use_adjusted BOOLEAN DEFAULT FALSE,
    upload_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    file_size_bytes BIGINT NOT NULL,
    width INT,
    height INT,
    duration_seconds FLOAT,  -- for videos
    INDEX idx_common_name (common_name),
    INDEX idx_upload_timestamp (upload_timestamp),
    INDEX idx_media_type (media_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- EXIF data
CREATE TABLE IF NOT EXISTS exif_data (
    id INT PRIMARY KEY AUTO_INCREMENT,
    media_id CHAR(36) NOT NULL,
    camera_make VARCHAR(100),
    camera_model VARCHAR(100),
    software VARCHAR(100),
    exposure_time VARCHAR(50),
    f_number VARCHAR(20),
    exposure_program VARCHAR(50),
    iso INT,
    focal_length VARCHAR(50),
    focal_length_35mm VARCHAR(50),
    digital_zoom_ratio VARCHAR(50),
    exposure_mode VARCHAR(50),
    white_balance VARCHAR(50),
    focus_mode VARCHAR(50),
    date_taken TIMESTAMP NULL,
    gps_latitude DECIMAL(10, 8),
    gps_longitude DECIMAL(11, 8),
    gps_altitude DECIMAL(10, 2),
    raw_exif_json TEXT,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
    INDEX idx_media_id (media_id),
    INDEX idx_gps (gps_latitude, gps_longitude)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sharpness analysis results
CREATE TABLE IF NOT EXISTS sharpness_analysis (
    id INT PRIMARY KEY AUTO_INCREMENT,
    media_id CHAR(36) NOT NULL,
    sharpness_score FLOAT NOT NULL,
    quality_rating ENUM('sharp', 'moderate', 'blurry') NOT NULL,
    sharpening_applied BOOLEAN DEFAULT FALSE,
    sharpening_strength FLOAT,
    analyzed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
    INDEX idx_media_id (media_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Image adjustment data
CREATE TABLE IF NOT EXISTS adjustment_data (
    id INT PRIMARY KEY AUTO_INCREMENT,
    media_id CHAR(36) NOT NULL,
    contrast_value FLOAT DEFAULT 0,
    brightness_value FLOAT DEFAULT 0,
    saturation_value FLOAT DEFAULT 0,
    gamma_value FLOAT DEFAULT 1.0,
    sharpness_value FLOAT DEFAULT 0,
    is_automatic BOOLEAN DEFAULT TRUE,
    adjustment_applied BOOLEAN DEFAULT FALSE,
    adjusted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
    INDEX idx_media_id (media_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Web enrichment data
CREATE TABLE IF NOT EXISTS enrichment_data (
    id INT PRIMARY KEY AUTO_INCREMENT,
    media_id CHAR(36) NOT NULL,
    description TEXT,
    latin_name VARCHAR(255),
    uk_distribution TEXT,
    similar_species TEXT,
    breeding_season VARCHAR(255),
    sexual_differences TEXT,
    habitat TEXT,
    location VARCHAR(255),
    historical_info TEXT,
    related_facts JSON,
    source_url VARCHAR(500),
    fetched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
    INDEX idx_media_id (media_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit trail for metadata changes
CREATE TABLE IF NOT EXISTS audit_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    media_id CHAR(36) NOT NULL,
    action ENUM('create', 'update', 'delete') NOT NULL,
    field_name VARCHAR(100),
    old_value TEXT,
    new_value TEXT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
    INDEX idx_media_id (media_id),
    INDEX idx_changed_at (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Web enrichment cache
CREATE TABLE IF NOT EXISTS enrichment_cache (
    id INT PRIMARY KEY AUTO_INCREMENT,
    common_name VARCHAR(255) UNIQUE NOT NULL,
    cached_data JSON NOT NULL,
    cached_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_common_name (common_name),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pages for multi-page website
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blog posts (foundation for future blog system)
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blog categories
CREATE TABLE IF NOT EXISTS blog_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blog post to category mapping
CREATE TABLE IF NOT EXISTS blog_post_categories (
    post_id INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (post_id, category_id),
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blog tags
CREATE TABLE IF NOT EXISTS blog_tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blog post to tag mapping
CREATE TABLE IF NOT EXISTS blog_post_tags (
    post_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (post_id, tag_id),
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Authentication sessions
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin123 - CHANGE THIS!)
-- Password hash generated with: password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12])
INSERT INTO admin_user (username, password_hash) 
VALUES ('admin', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5GyYqR5OwGW.u')
ON DUPLICATE KEY UPDATE username = username;
