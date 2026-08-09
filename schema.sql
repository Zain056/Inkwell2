-- ============================================================
--  INKWELL v3.0 — Complete Database Schema
--  Run this FRESH to set up your entire database.
--  Includes: Users (with profile), Stories (with covers),
--            Comments, Ratings, Reading Bookmarks
-- ============================================================

CREATE DATABASE IF NOT EXISTS inkwell_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE inkwell_db;

-- -----------------------------------------------------------
--  TABLE: users  (extended with profile fields)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    avatar      VARCHAR(255)  DEFAULT NULL,          -- filename in uploads/avatars/
    bio         TEXT          DEFAULT NULL,
    location    VARCHAR(100)  DEFAULT NULL,
    website     VARCHAR(255)  DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  TABLE: genres
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS genres (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  TABLE: stories  (extended with cover_image)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS stories (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    genre_id     INT UNSIGNED NOT NULL,
    title        VARCHAR(255) NOT NULL,
    content      LONGTEXT     NOT NULL,
    cover_image  VARCHAR(255) DEFAULT NULL,          -- filename in uploads/covers/
    status       ENUM('draft','published') DEFAULT 'draft',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  TABLE: comments
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS comments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    story_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    content     TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  TABLE: ratings
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS ratings (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    story_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    score       TINYINT UNSIGNED NOT NULL CHECK (score BETWEEN 1 AND 5),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_rating (story_id, user_id),
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  TABLE: reading_bookmarks  (NEW v3)
--  Saves each user's scroll position in each story (0–100%).
--  UNIQUE constraint means one bookmark per story per user,
--  using INSERT ... ON DUPLICATE KEY UPDATE for upsert.
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS reading_bookmarks (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    story_id    INT UNSIGNED NOT NULL,
    scroll_pct  FLOAT        NOT NULL DEFAULT 0,    -- 0.0 – 100.0
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (user_id, story_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  SEED: genres
-- -----------------------------------------------------------
INSERT IGNORE INTO genres (name) VALUES
    ('Fantasy'), ('Science Fiction'), ('Romance'), ('Mystery'),
    ('Horror'), ('Adventure'), ('Historical Fiction'), ('Poetry'),
    ('Thriller'), ('Non-Fiction'), ('Literary Fiction'), ('Young Adult');

-- -----------------------------------------------------------
--  MIGRATION NOTE (if upgrading from v2):
--  If you already have tables from v2, run these instead:
--
--  ALTER TABLE users
--      ADD COLUMN avatar     VARCHAR(255) DEFAULT NULL AFTER password,
--      ADD COLUMN bio        TEXT         DEFAULT NULL AFTER avatar,
--      ADD COLUMN location   VARCHAR(100) DEFAULT NULL AFTER bio,
--      ADD COLUMN website    VARCHAR(255) DEFAULT NULL AFTER location;
--
--  ALTER TABLE stories
--      ADD COLUMN cover_image VARCHAR(255) DEFAULT NULL AFTER status;
--
--  (Then run the CREATE TABLE for reading_bookmarks above)
-- -----------------------------------------------------------
