-- Content Calendar CMS Database Setup
-- This file creates the necessary tables for the Content Calendar CMS

-- Create database (uncomment if needed)
CREATE DATABASE content_calendar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE content_calendar;

-- Users table for authentication and user management
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
);

-- Content types table for categorizing content
CREATE TABLE content_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    color VARCHAR(7) DEFAULT '#007bff', -- Hex color for calendar display
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Content entries table for scheduled content
CREATE TABLE content_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content_type_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    content_url VARCHAR(500), -- URL for published content
    publish_date DATE NOT NULL,
    publish_time TIME DEFAULT '09:00:00',
    status ENUM('draft', 'scheduled', 'published', 'cancelled') DEFAULT 'draft',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    notes TEXT,
    tags VARCHAR(500), -- Comma-separated tags
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (content_type_id) REFERENCES content_types(id) ON DELETE RESTRICT,
    INDEX idx_user_id (user_id),
    INDEX idx_publish_date (publish_date),
    INDEX idx_status (status),
    INDEX idx_content_type (content_type_id)
);

-- Content collaborators table for team management
CREATE TABLE content_collaborators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('viewer', 'editor', 'owner') DEFAULT 'viewer',
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (content_id) REFERENCES content_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_collaboration (content_id, user_id),
    INDEX idx_content_id (content_id),
    INDEX idx_user_id (user_id)
);

-- Content comments table for collaboration
CREATE TABLE content_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (content_id) REFERENCES content_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_content_id (content_id),
    INDEX idx_created_at (created_at)
);

-- User sessions table for session management
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
);

-- Login attempts table for rate limiting and security
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(255) NOT NULL, -- username, email, or IP address
    attempt_time INT NOT NULL, -- Unix timestamp
    ip_address VARCHAR(45),
    user_agent TEXT,
    success BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_identifier (identifier),
    INDEX idx_attempt_time (attempt_time),
    INDEX idx_ip_address (ip_address)
);

-- Insert default content types
INSERT INTO content_types (name, description, color) VALUES
('Blog Post', 'Written articles and blog content', '#28a745'),
('Social Media', 'Social media posts and updates', '#17a2b8'),
('Video', 'Video content and releases', '#dc3545'),
('Newsletter', 'Email newsletters and campaigns', '#ffc107'),
('Podcast', 'Audio content and podcast episodes', '#6f42c1'),
('Webinar', 'Live webinars and online events', '#fd7e14'),
('Press Release', 'Official announcements and press releases', '#20c997'),
('Product Launch', 'Product announcements and launches', '#e83e8c');

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@example.com', '$2y$10$4xM6YJHFhLtWb0upGRw5Le5WrhUzBfj5rIIlfTvkuGgNVuzGXy8wW', 'System Administrator', 'admin');

-- Insert sample content entries for demonstration
INSERT INTO content_entries (user_id, content_type_id, title, description, publish_date, status, priority, notes, tags) VALUES
(1, 1, 'Welcome to Our New Blog', 'Introduction post for our company blog', CURDATE() + INTERVAL 1 DAY, 'scheduled', 'high', 'Make sure to include company overview and mission statement', 'welcome,introduction,company'),
(1, 2, 'Product Launch Announcement', 'Social media campaign for new product', CURDATE() + INTERVAL 3 DAY, 'draft', 'high', 'Coordinate with marketing team for graphics', 'product,launch,social'),
(1, 3, 'Tutorial Video Series', 'Educational video content for customers', CURDATE() + INTERVAL 7 DAY, 'draft', 'medium', 'Script needs review from technical team', 'tutorial,education,video'),
(1, 4, 'Monthly Newsletter', 'Company updates and industry news', CURDATE() + INTERVAL 14 DAY, 'draft', 'medium', 'Include customer success stories', 'newsletter,monthly,updates');

-- Create views for easier data retrieval
CREATE VIEW content_calendar_view AS
SELECT 
    ce.id,
    ce.title,
    ce.description,
    ce.publish_date,
    ce.publish_time,
    ce.status,
    ce.priority,
    ce.notes,
    ce.tags,
    ct.name as content_type,
    ct.color as type_color,
    u.username,
    u.full_name as author_name,
    ce.created_at,
    ce.updated_at
FROM content_entries ce
JOIN content_types ct ON ce.content_type_id = ct.id
JOIN users u ON ce.user_id = u.id
ORDER BY ce.publish_date ASC, ce.publish_time ASC;

-- Create indexes for better performance
CREATE INDEX idx_content_publish_datetime ON content_entries(publish_date, publish_time);
CREATE INDEX idx_content_status_date ON content_entries(status, publish_date);
CREATE INDEX idx_content_user_date ON content_entries(user_id, publish_date);

-- Create stored procedure for content statistics
DELIMITER //
CREATE PROCEDURE GetContentStats(IN user_id_param INT)
BEGIN
    SELECT 
        COUNT(*) as total_content,
        COUNT(CASE WHEN status = 'draft' THEN 1 END) as draft_count,
        COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_count,
        COUNT(CASE WHEN status = 'published' THEN 1 END) as published_count,
        COUNT(CASE WHEN publish_date = CURDATE() THEN 1 END) as today_count,
        COUNT(CASE WHEN publish_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY THEN 1 END) as week_count
    FROM content_entries 
    WHERE user_id = user_id_param OR user_id_param IS NULL;
END //
DELIMITER ;

