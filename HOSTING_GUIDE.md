# Inkwell — Live Database Hosting Guide

## Choose Your Path

| Option | Cost | Best For |
|---|---|---|
| **db4free.net** | 🆓 Free | Database only (testing) |
| **InfinityFree** | 🆓 Free | PHP + MySQL, no budget |
| **Railway** | ~$5/mo credit | Modern, easy deploys |
| **Hostinger** | $2.99/mo | Best value production ✅ |

---

## Option A — 100% Free: db4free.net (Database Only)

Use this to test your live database while keeping XAMPP for PHP.

### Steps
1. Go to [db4free.net](https://www.db4free.net) → **Sign Up**
2. Fill in: **Database name**, **Username**, **Password**, **Email**
3. Confirm email → your DB is live instantly
4. Open **phpMyAdmin** at `https://www.db4free.net/phpMyAdmin`
5. Import your `schema.sql` (Import → Choose file → Go)
6. Update your local `.env`:

```ini
DB_HOST=db4free.net
DB_NAME=your_database_name
DB_USER=your_username
DB_PASS=your_password
```

> **Limits:** 200 MB storage, shared server. Fine for development.

---

## Option B — Free PHP + MySQL: InfinityFree

Everything free — PHP hosting + MySQL database together.

### Steps
1. Sign up at [infinityfree.com](https://www.infinityfree.com)
2. Create an account → **Add Hosting Account**
3. Choose a free subdomain (e.g., `yourname.rf.gd`)
4. In the control panel → **MySQL Databases**
   - Create a new database → note name, user, password, host
5. Open the provided phpMyAdmin URL → Import `schema.sql`
6. Upload your project files via **File Manager** or **FTP** (FileZilla)
7. Update your `.env` with the MySQL credentials shown in the panel

> **Limits:** Some CPU restrictions, 5 GB storage. Good for portfolio projects.

---

## Option C — Recommended Production: Hostinger ✅

**$2.99/mo** — everything included: PHP 8.x, MySQL 8, SSL, and a control panel.

### Step 1: Purchase Hosting
1. Go to [hostinger.com](https://www.hostinger.com) → Single Web Hosting → Purchase
2. Choose a domain or use a free subdomain
3. Complete payment → access hPanel dashboard

### Step 2: Create Your Database
1. hPanel → **Databases** → **MySQL Databases**
2. Click **Create New Database**
3. Set a database name, username, strong password → **Create**
4. Note down:
   - Database name: `u123456789_inkwell`
   - Username: `u123456789_dbuser`
   - Password: your password
   - Host: `localhost` (always localhost on shared hosting)

### Step 3: Import Schema
1. hPanel → **phpMyAdmin** → select your database
2. Click **Import** → Choose `schema.sql` → **Go**

### Step 4: Upload Files
**Option 1 — File Manager (easiest)**
1. hPanel → **File Manager** → open `public_html/`
2. Upload your `inkwell2/` project contents directly into `public_html/`

**Option 2 — FTP (recommended for large projects)**
1. hPanel → **FTP Accounts** → note host, user, port
2. Use [FileZilla](https://filezilla-project.org/) → connect → drag project to `public_html/`

### Step 5: Update .env on server
Edit `.env` via File Manager:

```ini
DB_HOST=localhost
DB_NAME=u123456789_inkwell
DB_USER=u123456789_dbuser
DB_PASS=YourStrongPasswordHere
```

### Step 6: Set Folder Permissions
In File Manager, right-click each `uploads/` subfolder → **Change Permissions** → set to `755`:
- `uploads/`
- `uploads/avatars/`
- `uploads/covers/`
- `uploads/story_images/`

### Step 7: Enable SSL (HTTPS)
1. hPanel → **SSL** → **Force HTTPS** → Enable
2. Done — your site is fully secure with a padlock!

---

## Option D — Modern Deploy: Railway

Railway has a free $5/mo credit (enough for a small app).

### Steps
1. Go to [railway.app](https://railway.app) → Sign in with GitHub
2. Click **New Project** → **Provision MySQL**
3. Railway gives you: `MYSQL_HOST`, `MYSQL_USER`, `MYSQL_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_PORT`
4. Connect via **TablePlus** or **DBeaver** → run `schema.sql`
5. Push PHP code to GitHub → Railway auto-deploys
6. Set environment variables in Railway dashboard (replaces your `.env`)

---

## Security Checklist

> **NEVER commit your `.env` to GitHub.** It is already in `.gitignore`.

Add this to your `public_html/.htaccess` on live hosting:
```apache
# Block direct .env access
<Files .env>
    Order allow,deny
    Deny from all
</Files>
```

---

## Migration Checklist: Local → Live

- [ ] Export local DB: phpMyAdmin → Export → Quick → SQL
- [ ] Create database on your host's panel
- [ ] Import `schema.sql` via live phpMyAdmin
- [ ] Upload all project files to `public_html/`
- [ ] Update `.env` with live credentials
- [ ] Set `uploads/` subfolders to permission `755`
- [ ] Test registration, login, story creation, image upload
- [ ] Enable Force HTTPS / SSL

---

## Recommended Stack

```
Hostinger Shared Hosting ($2.99/mo)
    PHP 8.2
    MySQL 8.0
    Free SSL (Let's Encrypt, auto-renewed)
    File Manager + FTP
    phpMyAdmin for DB management
```

This is all you need to run Inkwell in production.
