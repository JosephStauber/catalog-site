# Lightweight Login-Gated Catalog

A lightweight PHP 8 + MySQL/MariaDB catalog/menu system intended for shared hosting. It requires authentication for all catalog access and keeps storage minimal.

## Folder Structure
```
/ (project root)
├── database/
│   └── migration.sql
├── includes/
│   ├── auth.php
│   ├── bootstrap.php
│   ├── csrf.php
│   ├── db.php
│   ├── env.php
│   └── helpers.php
├── public/
│   ├── admin/
│   │   ├── general.php
│   │   ├── inventory.php
│   │   ├── nav.php
│   │   └── users.php
│   ├── assets/
│   │   └── styles.css
│   ├── catalog.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   └── product.php
├── uploads/
│   └── .htaccess
├── .env.example
└── README.md
```

## Installation (Shared Hosting)
1. Upload the project files to your hosting account. Point your domain or subdomain document root to the `public/` folder.
2. Create a MySQL/MariaDB database and user in your hosting control panel.
3. Import `database/migration.sql` using phpMyAdmin or the MySQL CLI.
4. Copy `.env.example` to `.env` in the project root and update database credentials.
5. Create your first admin user directly in the database:
   ```sql
   INSERT INTO users (username, password_hash, nickname, role, active, created_at, updated_at)
   VALUES ('admin', '$2y$10$replace_with_password_hash', 'Admin', 'admin', 1, NOW(), NOW());
   ```
   Use PHP to generate a hash: `password_hash('your_password', PASSWORD_DEFAULT)`.
6. Log in at `/login.php` and begin configuring categories, products, sales, featured items, and announcements.

## Local Demo Mode (No Database Required)
If you just want to preview the UI without setting up MySQL, enable demo mode:
1. Copy `.env.example` to `.env`.
2. Set `DEMO_MODE=true` in `.env`.
3. Start the PHP server from the project root:
   ```bash
   php -S localhost:8080 -t public
   ```
4. Visit `http://localhost:8080/` and log in with any username/password.
5. Stop the server with `Ctrl + C` in the terminal to turn off the site locally.
6. To disable demo mode, set `DEMO_MODE=false` (or remove `.env`).

## Security Notes
- All POST forms are protected with CSRF tokens.
- Sessions are configured for strict mode and HTTP-only cookies, with secure cookies enabled on HTTPS.
- Image uploads accept JPG/PNG/WEBP and are stored in `/uploads` with randomized filenames.
- Login rate limiting is handled per-username using `failed_attempts` and `lock_until`.

## Usage
- `/` redirects to login or catalog.
- `/catalog.php` lists products and featured items.
- `/product.php?id=###` shows product details and tiered pricing.
- `/admin/*` pages are restricted to admin users.
