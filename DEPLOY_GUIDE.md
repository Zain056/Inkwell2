# Inkwell — Complete Deployment Guide

## Option A: Railway (RECOMMENDED — Full PHP + MySQL, File Uploads Work)

Railway is the **best option** for this PHP project. It supports PHP natively,
MySQL database, and persistent file uploads. Free $5 credit/month (no card needed).

---

### Step 1: Create a Free Railway Account
1. Go to **https://railway.app**
2. Click "Login" → "Login with GitHub" (create a GitHub account if you don't have one)

---

### Step 2: Push Your Project to GitHub
Run these commands in PowerShell inside `C:\xampp\htdocs\inkwell2`:

```powershell
git init
git add .
git commit -m "Initial Inkwell commit"
```

Then:
1. Go to **https://github.com/new**
2. Create a new repository called `inkwell`
3. Follow the shown commands to push (copy from GitHub page)

---

### Step 3: Create Your Database on Railway
1. Go to **https://railway.app/new**
2. Click **"Add a service"** → **"Database"** → **"Add MySQL"**
3. Wait ~30 seconds for it to provision
4. Click your MySQL service → **"Connect"** tab
5. Note down these credentials:
   - `MYSQLHOST`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`, `MYSQLPORT`

---

### Step 4: Import Your Database Schema
1. In Railway's MySQL service, click **"Query"** tab (or use the provided MySQL URL)
2. Copy and paste the content of `schema.sql` into the query editor
3. Click **Run** — this creates all your tables
4. Then paste and run `migration_v3.sql` for the extra columns

**Alternative (Desktop):** Use [TablePlus](https://tableplus.com/) (free):
1. New Connection → MySQL
2. Paste the Railway connection credentials
3. Import → `schema.sql`, then `migration_v3.sql`

---

### Step 5: Deploy Your PHP App on Railway
1. Go to **https://railway.app/new**
2. Click **"Deploy from GitHub repo"** → Select your `inkwell` repo
3. Railway will auto-detect PHP and deploy it

---

### Step 6: Add Environment Variables
In Railway → your app service → **Variables** tab, add:

```
DB_HOST     = (your Railway MySQL MYSQLHOST value)
DB_PORT     = (your Railway MySQL MYSQLPORT value)
DB_NAME     = (your Railway MySQL MYSQLDATABASE value)
DB_USER     = (your Railway MySQL MYSQLUSER value)
DB_PASS     = (your Railway MySQL MYSQLPASSWORD value)
APP_ENV     = production
```

---

### Step 7: Go Live!
Railway will give you a URL like `https://inkwell-production.up.railway.app`.
Your site is live! 🎉

---
---

## Option B: Vercel + Supabase (Advanced — No File Uploads)

> ⚠️ **Warning:** Vercel is serverless — uploaded images (avatars, story covers)
> will NOT persist between requests. Use Cloudinary for images if you choose Vercel.

### Step 1: Create Supabase Database (Free Forever)
1. Go to **https://supabase.com** → "Start your project" (free, no credit card)
2. Create a new project, choose a region, set a password
3. Go to **Project Settings → Database**
4. Note the **Connection String** (URI format)

### Step 2: Import Schema to Supabase
1. In Supabase → **SQL Editor**
2. Paste and run `schema_postgresql.sql` (see below — different from MySQL schema)
3. Then run `migration_v3.sql` (use PostgreSQL version)

### Step 3: Deploy to Vercel
1. Push to GitHub (same as Step 2 above)
2. Go to **https://vercel.com** → "New Project" → import your GitHub repo
3. Vercel detects PHP via `vercel.json` (already configured in your project)
4. Add environment variables:

```
DB_HOST     = db.YOURPROJECT.supabase.co
DB_PORT     = 5432
DB_NAME     = postgres
DB_USER     = postgres
DB_PASS     = (your Supabase password)
DB_DRIVER   = pgsql
```

5. Click **Deploy** → Done!

---

## Your .env File (Local Development)

Your `C:\xampp\htdocs\inkwell2\.env` should look like:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=inkwell_db
DB_USER=root
DB_PASS=
APP_ENV=local
```

For production (Railway), these are set as environment variables — never commit `.env` to GitHub!

---

## Setting Up Tip Jar (Earn Money from Inkwell)

### Option 1: Ko-fi (Easiest)
1. Sign up at **https://ko-fi.com**
2. Set up your page (it takes 5 minutes)
3. Copy your Ko-fi URL: `https://ko-fi.com/YOURNAME`
4. In Inkwell: Login → Edit Profile → **Website** field → paste Ko-fi URL
5. Now a "☕ Buy a Coffee" button appears on ALL your story pages!

### Option 2: PayPal.me
1. Create a PayPal account → Go to **paypal.me/YOURNAME**
2. Set up your PayPal.me page
3. Paste the URL in your Inkwell profile Website field

### Monetization Roadmap (Planned Features)
- **Premium Stories** — Mark stories as paid, unlock with credits
- **Author Subscriptions** — Readers subscribe to their favourite authors
- **Google AdSense** — Add ads to the story reader page
- **Writing Contests** — Paid entry, prize pool
- **Inkwell Pro Membership** — $4.99/month for ad-free + premium stories

---

## Custom Domain (Optional)
1. Buy a domain at **Namecheap** or **Cloudflare Registrar** (~$10/year)
2. Railway: Your app → Settings → Custom Domain → Add your domain
3. Update your domain's DNS records as Railway shows you
4. Done! Your site is now at `www.inkwell-yourname.com` 🌍
