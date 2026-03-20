CREATE DATABASE IF NOT EXISTS url_shortener CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE url_shortener;

CREATE TABLE IF NOT EXISTS urls (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    original_url TEXT NOT NULL,
    short_code VARCHAR(32) NOT NULL UNIQUE,
    short_url VARCHAR(255) NOT NULL,
    clicks INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS accesses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    url_id INT UNSIGNED NOT NULL,
    ip VARCHAR(45) NOT NULL,
    country VARCHAR(32) NOT NULL DEFAULT 'Unknown',
    accessed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_accesses_url FOREIGN KEY (url_id) REFERENCES urls(id) ON DELETE CASCADE,
    INDEX idx_url_id (url_id),
    INDEX idx_accessed_at (accessed_at)
) ENGINE=InnoDB;
