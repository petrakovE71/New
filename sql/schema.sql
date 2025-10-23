-- =============================================
-- News Aggregator Database Schema
-- =============================================

CREATE DATABASE IF NOT EXISTS news_aggregator
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE news_aggregator;

-- =============================================
-- Table: news
-- =============================================
CREATE TABLE IF NOT EXISTS news (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- RSS fields
    guid VARCHAR(255) NOT NULL UNIQUE COMMENT 'Unique identifier from RSS',
    title VARCHAR(500) NOT NULL COMMENT 'News title',
    link VARCHAR(500) NOT NULL COMMENT 'Original news URL',
    description TEXT COMMENT 'News content/description',
    pub_date DATETIME NOT NULL COMMENT 'Publication date from RSS',
    category VARCHAR(100) DEFAULT NULL COMMENT 'News category',

    -- Media
    image_url VARCHAR(500) DEFAULT NULL COMMENT 'Image URL from enclosure',

    -- Additional fields
    priority TINYINT UNSIGNED DEFAULT 0 COMMENT 'News priority from rian:priority',
    type VARCHAR(50) DEFAULT 'article' COMMENT 'Content type (article, video, etc)',

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation time',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Record update time',

    -- Indexes for performance
    INDEX idx_pub_date (pub_date DESC) COMMENT 'For date filtering and sorting',
    INDEX idx_category (category) COMMENT 'For category filtering',
    INDEX idx_priority (priority) COMMENT 'For priority sorting',
    INDEX idx_created_at (created_at DESC) COMMENT 'For recent news queries',

    -- Composite indexes for common queries
    INDEX idx_category_date (category, pub_date DESC) COMMENT 'For category + date queries',
    INDEX idx_priority_date (priority, pub_date DESC) COMMENT 'For priority + date queries',

    -- Full-text search index
    FULLTEXT INDEX idx_search (title, description) COMMENT 'For full-text search'

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='News articles from RSS feed';

-- =============================================
-- Table: parse_log (optional, for monitoring)
-- =============================================
CREATE TABLE IF NOT EXISTS parse_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    started_at DATETIME NOT NULL COMMENT 'Parse start time',
    finished_at DATETIME DEFAULT NULL COMMENT 'Parse finish time',
    news_fetched INT DEFAULT 0 COMMENT 'Total news in RSS',
    news_added INT DEFAULT 0 COMMENT 'New news added to DB',
    news_updated INT DEFAULT 0 COMMENT 'Existing news updated',
    status ENUM('running', 'success', 'error') DEFAULT 'running' COMMENT 'Parse status',
    error_message TEXT DEFAULT NULL COMMENT 'Error details if failed',

    INDEX idx_started_at (started_at DESC)

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='RSS parsing history log';

-- =============================================
-- Sample data (optional, for testing)
-- =============================================
-- INSERT INTO news (guid, title, link, description, pub_date, category, image_url, priority, type) VALUES
-- ('https://ria.ru/example1', 'Тестовая новость 1', 'https://ria.ru/example1', 'Описание тестовой новости 1', NOW(), 'Политика', NULL, 3, 'article'),
-- ('https://ria.ru/example2', 'Тестовая новость 2', 'https://ria.ru/example2', 'Описание тестовой новости 2', NOW() - INTERVAL 1 DAY, 'Экономика', NULL, 2, 'article');
