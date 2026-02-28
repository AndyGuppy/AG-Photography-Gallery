-- Initial MySQL setup script
-- This file runs automatically when the MySQL container is first created

-- Create additional databases if needed
-- CREATE DATABASE IF NOT EXISTS test_db;

-- Grant privileges
-- GRANT ALL PRIVILEGES ON test_db.* TO 'dev_user'@'%';

-- Flush privileges
FLUSH PRIVILEGES;

-- Example table (optional)
-- USE dev_database;
-- CREATE TABLE IF NOT EXISTS example (
--     id INT AUTO_INCREMENT PRIMARY KEY,
--     name VARCHAR(255) NOT NULL,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );
