-- ============================================================
-- Migration: Add music, video, and page support to Inkwell2
-- Run this in phpMyAdmin after importing the base schema.sql
-- ============================================================

USE inkwell_db;

-- -----------------------------------------------------------
-- 1. Add music/video columns to stories table
-- -----------------------------------------------------------
ALTER TABLE stories
  ADD COLUMN IF NOT EXISTS music_file       VARCHAR(255) DEFAULT NULL COMMENT 'filename in uploads/music/',
  ADD COLUMN IF NOT EXISTS music_start_page INT UNSIGNED DEFAULT 1 COMMENT 'Page where music starts playing',
  ADD COLUMN IF NOT EXISTS music_end_page   INT UNSIGNED DEFAULT NULL COMMENT 'Page where music stops (NULL = forever)',
  ADD COLUMN IF NOT EXISTS music_position   ENUM('start','end','both') DEFAULT 'start' COMMENT 'Play at start or end of pages',
  ADD COLUMN IF NOT EXISTS video_file       VARCHAR(255) DEFAULT NULL COMMENT 'filename in uploads/videos/',
  ADD COLUMN IF NOT EXISTS video_page       INT UNSIGNED DEFAULT 1 COMMENT 'Page where video appears',
  ADD COLUMN IF NOT EXISTS views            INT UNSIGNED DEFAULT 0;

-- -----------------------------------------------------------
-- 2. Create story_pages table for pre-computed page splits
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS story_pages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    story_id    INT UNSIGNED NOT NULL,
    page_number SMALLINT UNSIGNED NOT NULL,
    content     MEDIUMTEXT NOT NULL,
    word_count  SMALLINT UNSIGNED DEFAULT 0,
    UNIQUE KEY unique_page (story_id, page_number),
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- 3. Add reading_mode preference to users
-- -----------------------------------------------------------
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS reading_font    VARCHAR(50) DEFAULT 'Lora',
  ADD COLUMN IF NOT EXISTS reading_size    TINYINT DEFAULT 17,
  ADD COLUMN IF NOT EXISTS reading_mode    ENUM('dark','sepia','paper') DEFAULT 'dark',
  ADD COLUMN IF NOT EXISTS writing_goal    SMALLINT UNSIGNED DEFAULT 0 COMMENT 'Daily word goal';

-- -----------------------------------------------------------
-- 4. Create page_bookmarks table
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS page_bookmarks (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    story_id    INT UNSIGNED NOT NULL,
    page_number SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_page_bookmark (user_id, story_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
