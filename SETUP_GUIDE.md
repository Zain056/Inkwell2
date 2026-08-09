# 🖋️ Inkwell2 — Complete Setup Guide

Welcome to **Inkwell2**, the modern literary writing, publishing, and reading platform! This guide walks you step-by-step through setting up your environment, database, file upload structures, XAMPP configuration, and Gemini AI features.

---

## 📋 Table of Contents
- [Section 1: Database Setup (XAMPP / MySQL)](#-section-1-database-setup-xampp--mysql)
- [Section 2: Gemini AI API Key Setup](#-section-2-gemini-ai-api-key-setup)
- [Section 3: Upload Directory & Security Setup](#-section-3-upload-directory--security-setup)
- [Section 4: XAMPP & PHP Configuration](#-section-4-xampp--php-configuration)
- [Section 5: Quick Start Checklist](#-section-5-quick-start-checklist)
- [Section 6: Troubleshooting & Common Fixes](#-section-6-troubleshooting--common-fixes)

---

## 🗄️ Section 1: Database Setup (XAMPP / MySQL)

> [!IMPORTANT]
> Ensure Apache and MySQL modules are running in your **XAMPP Control Panel** before proceeding with database creation.

### Step 1: Access phpMyAdmin & Create Database
1. Open your browser and navigate to `http://localhost/phpmyadmin` (or click **Admin** next to MySQL in XAMPP Control Panel).
2. Click on **Databases** tab in the top menu bar.
3. In the **Create database** field:
   - **Database name:** `inkwell_db`
   - **Collation:** `utf8mb4_unicode_ci`
4. Click **Create**.

### Step 2: Import Core Schema
1. Select `inkwell_db` from the left sidebar in phpMyAdmin.
2. Click the **Import** tab on the top menu.
3. Click **Choose File** and locate `schema.sql` located inside your project root (`C:\xampp\htdocs\inkwell2\schema.sql`).
4. Scroll to the bottom and click **Import** (or **Go**).

### Step 3: Apply Multimedia & Pagination Schema Migration
If you already have existing database tables, run the following SQL migration script to enable background music support, video embeds, and multi-page story features.

1. Select `inkwell_db` in phpMyAdmin.
2. Click on the **SQL** tab.
3. Paste the migration code below and click **Go**:

```sql
-- Migration: Add Music, Video, and Story Pages support to Inkwell2
ALTER TABLE stories
  ADD COLUMN music_file     VARCHAR(255) DEFAULT NULL COMMENT 'filename in uploads/music/',
  ADD COLUMN music_start_page INT UNSIGNED DEFAULT 1,
  ADD COLUMN music_end_page   INT UNSIGNED DEFAULT NULL,
  ADD COLUMN video_file     VARCHAR(255) DEFAULT NULL COMMENT 'filename in uploads/videos/',
  ADD COLUMN video_page     INT UNSIGNED DEFAULT 1,
  ADD COLUMN music_position ENUM('start','end','both') DEFAULT 'start';

CREATE TABLE IF NOT EXISTS story_pages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    story_id    INT UNSIGNED NOT NULL,
    page_number SMALLINT UNSIGNED NOT NULL,
    content     MEDIUMTEXT NOT NULL,
    UNIQUE KEY unique_page (story_id, page_number),
    FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

> [!TIP]
> Verified schema structures allow Inkwell2 to stream audio tracks per chapter, display background video backgrounds, and paginate long works seamlessly.

---

## 🤖 Section 2: Gemini AI API Key Setup

Inkwell2 integrates Google's **Gemini AI** to power smart assistance features like story brainstorming, grammar polished suggestions, automated tagging, and summary generation.

### Step 1: Obtain a Free Gemini API Key
1. Go to **[Google AI Studio](https://aistudio.google.com)**.
2. Sign in with your Google account.
3. Click **Get API key** in the top-left navigation.
4. Click **Create API key** (you can select an existing Google Cloud project or generate one automatically).
5. Copy your newly generated API key string (e.g., `AIzaSy...`).

> [!NOTE]
> **Free Tier Limits for Gemini 1.5 Flash:**
> - **Requests Per Minute (RPM):** 15
> - **Requests Per Day (RPD):** 1,500
> - **Tokens Per Minute (TPM):** 1,000,000
> - **Cost:** Completely Free for standard development!

### Step 2: Configure Environment Variables
1. Open your project root at `C:\xampp\htdocs\inkwell2\`.
2. Locate or create a file named `.env` (or copy `.env.example` to `.env`).
3. Add or update your Gemini key:

```ini
# Inkwell2 Environment Configuration
DB_HOST=localhost
DB_NAME=inkwell_db
DB_USER=root
DB_PASS=

# Gemini AI API Integration Key
GEMINI_API_KEY=AIzaSy_your_actual_api_key_here
```

### Step 3: Non-Configured Key Behavior
If `GEMINI_API_KEY` is left blank or unconfigured:
- Inkwell2 AI features gracefully fallback.
- An interactive banner or friendly setup modal alerts writers: *"Gemini AI assistance is disabled until an API key is configured in .env"*.
- Standard manual editing and reading functions remain 100% operational.

---

## 📁 Section 3: Upload Directory & Security Setup

Inkwell2 requires dedicated directories under `htdocs/inkwell2/uploads/` to store user avatars, book covers, audio files, and video media.

### Step 1: Create Upload Subdirectories
Ensure the following directory tree exists inside your project root:

```text
inkwell2/
└── uploads/
    ├── avatars/        # Profile photos
    ├── covers/         # Book cover artwork
    ├── music/          # Background audio tracks (.mp3, .ogg, .wav)
    ├── story_images/   # Embedded chapter illustrations
    └── videos/         # Trailer & background video files (.mp4, .webm)
```

> [!TIP]
> On Windows XAMPP environments, permissions are managed automatically. On Unix/Linux production hosts, grant proper write permissions:
> ```bash
> chmod -R 755 uploads/
> ```

### Step 2: Upload Directory Security (`.htaccess`)
To prevent remote code execution vulnerabilities (e.g., uploading PHP files via image or media fields), create a `.htaccess` file inside `uploads/`:

**File Location:** `C:\xampp\htdocs\inkwell2\uploads\.htaccess`

```apache
# Disable PHP script execution inside upload folders
<FilesMatch "\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi)$">
    Require all denied
</FilesMatch>

# Allow only standard media formats
Options -Indexes
```

---

## ⚙️ Section 4: XAMPP & PHP Configuration

Because Inkwell2 supports uploading high-res covers, audio files, and background videos, default PHP upload limits must be adjusted in `php.ini`.

### Step 1: Locate `php.ini` in XAMPP
1. Open **XAMPP Control Panel**.
2. Next to the **Apache** service, click the **Config** button.
3. Select **PHP (php.ini)** from the menu.
   *(Alternatively, navigate directly to `C:\xampp\php\php.ini`)*.

### Step 2: Enable Required PHP Extensions
Search for the following extension lines in `php.ini` and ensure they do **NOT** have a semicolon `;` at the beginning:

| Extension Line | Purpose |
| :--- | :--- |
| `extension=pdo_mysql` | MySQL database connection driver |
| `extension=fileinfo` | MIME type verification for media uploads |
| `extension=gd` | Image resizing and thumbnail creation |
| `extension=mbstring` | Multibyte string processing for rich formatting |

### Step 3: Increase File Upload & Execution Limits
Search for these configuration directives in `php.ini` and adjust their values as shown:

```ini
; Maximum allowed size for uploaded files
upload_max_filesize = 50M

; Maximum size of POST data that PHP will accept
post_max_size = 50M

; Maximum amount of memory a script may consume
memory_limit = 256M

; Maximum execution time of each script, in seconds
max_execution_time = 300
```

> [!WARNING]
> After saving changes in `php.ini`, you **MUST restart Apache** in the XAMPP Control Panel for updates to take effect!

---

## ✅ Section 5: Quick Start Checklist

Use this checklist to track your installation progress:

- [ ] **Step 1:** Apache and MySQL services started in XAMPP Control Panel.
- [ ] **Step 2:** Created database `inkwell_db` in phpMyAdmin.
- [ ] **Step 3:** Imported `schema.sql` base tables.
- [ ] **Step 4:** Executed the multimedia & pages SQL migration query.
- [ ] **Step 5:** Generated a free Gemini API key from [Google AI Studio](https://aistudio.google.com).
- [ ] **Step 6:** Created `.env` file and set `GEMINI_API_KEY`.
- [ ] **Step 7:** Created subdirectories `covers`, `avatars`, `music`, `videos`, `story_images` inside `uploads/`.
- [ ] **Step 8:** Added `.htaccess` security file in `uploads/` directory.
- [ ] **Step 9:** Enabled `pdo_mysql`, `gd`, and `fileinfo` extensions in `php.ini`.
- [ ] **Step 10:** Set `upload_max_filesize = 50M` and `post_max_size = 50M` in `php.ini`.
- [ ] **Step 11:** Restarted Apache in XAMPP.
- [ ] **Step 12:** Launched application at `http://localhost/inkwell2`.

---

## 🔍 Section 6: Troubleshooting & Common Fixes

### 1. Database Connection Error (`SQLSTATE[HY000] [2002]`)
* **Cause:** MySQL service is stopped or port `3306` is blocked by another process.
* **Fix:** Open XAMPP Control Panel, ensure MySQL is green. If port 3306 is occupied, change the MySQL port in `my.ini` or terminate conflicting software (e.g., Skype, native MySQL services).

### 2. "File exceeds upload_max_filesize" Error
* **Cause:** PHP default upload limit is set to 2MB.
* **Fix:** Ensure both `upload_max_filesize` AND `post_max_size` are set to `50M` or higher in `php.ini`, then restart Apache.

### 3. Gemini AI Features Show Warning / Error
* **Cause:** Invalid or missing `GEMINI_API_KEY` in `.env`.
* **Fix:** Double check `.env` syntax (no quotes or extra spaces around key). Test your key directly in Google AI Studio to confirm quota status.

### 4. Audio / Video Not Playing in Reader View
* **Cause:** Missing MIME headers or invalid media file paths.
* **Fix:** Check browser DevTools console (F12) network tab. Verify uploaded files exist in `uploads/music/` or `uploads/videos/`.

### 5. Broken Cover Thumbnails
* **Cause:** `gd` extension disabled in PHP.
* **Fix:** Open `php.ini`, ensure `extension=gd` is uncommented, save file, and restart Apache.

---

*Inkwell2 Setup Guide — Crafting stories with music, media, and intelligence.* 🎨✨
