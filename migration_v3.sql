-- ============================================================
--  INKWELL v3 — Migration Script (Run this once!)
--
--  USE THIS if you already have an inkwell_db from the
--  previous version and want to keep your existing stories,
--  users, and comments.
--
--  This script ONLY adds new columns — it never deletes data.
--  Safe to run multiple times (IF NOT EXISTS is idempotent).
--
--  HOW TO RUN:
--  1. Open phpMyAdmin → select "inkwell_db" → SQL tab
--  2. Paste this entire file → click Go
--  ============================================================

USE inkwell_db;

-- -----------------------------------------------------------
--  1. Add profile columns to users
-- -----------------------------------------------------------
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS avatar   VARCHAR(255) DEFAULT NULL AFTER password,
    ADD COLUMN IF NOT EXISTS bio      TEXT         DEFAULT NULL AFTER avatar,
    ADD COLUMN IF NOT EXISTS location VARCHAR(100) DEFAULT NULL AFTER bio,
    ADD COLUMN IF NOT EXISTS website  VARCHAR(255) DEFAULT NULL AFTER location;

-- -----------------------------------------------------------
--  2. Add cover image + view counter to stories
-- -----------------------------------------------------------
ALTER TABLE stories
    ADD COLUMN IF NOT EXISTS cover_image VARCHAR(255) DEFAULT NULL AFTER status,
    ADD COLUMN IF NOT EXISTS views       INT UNSIGNED DEFAULT 0   AFTER cover_image;

-- -----------------------------------------------------------
--  3. Add comments table (if missing from older v1 installs)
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
--  4. Add ratings table (if missing)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS ratings (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    story_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    score       TINYINT UNSIGNED NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_rating (story_id, user_id),
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  5. Create reading_bookmarks (new in v3)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS reading_bookmarks (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    story_id    INT UNSIGNED NOT NULL,
    scroll_pct  FLOAT NOT NULL DEFAULT 0,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (user_id, story_id),
    FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
--  6. Add missing genres (INSERT IGNORE = safe if they exist)
-- -----------------------------------------------------------
INSERT IGNORE INTO genres (name) VALUES
    ('Literary Fiction'), ('Young Adult'), ('Fantasy'),
    ('Science Fiction'), ('Romance'), ('Mystery'), ('Horror'),
    ('Adventure'), ('Historical Fiction'), ('Poetry'),
    ('Thriller'), ('Non-Fiction');

-- -----------------------------------------------------------
--  Done! Your existing users, stories, and comments are safe.
-- -----------------------------------------------------------
SELECT 'Migration complete. All existing data preserved.' AS result;
