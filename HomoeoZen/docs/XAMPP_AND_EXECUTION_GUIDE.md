# XAMPP Setup & Local Execution Guide

## 1. Prerequisites
- **XAMPP** (Apache + MySQL/MariaDB + PHP 8.x)
- A modern web browser (Chrome, Edge, Firefox)

## 2. Installation
1. Copy the `HomoeoZen` folder into `C:\xampp\htdocs\HomoeoZen`.
2. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

## 3. Database Import (phpMyAdmin)
1. Open `http://localhost/phpmyadmin`.
2. Click **Import** in the top navigation.
3. Select `C:\xampp\htdocs\HomoeoZen\database\schema.sql`.
4. Click **Go** to create the `homoeozen` database, all 14 tables, and `[DEMO]` seed records.

## 4. Database Configuration
Connection defaults in `config/database.php` match standard XAMPP (`127.0.0.1`, port `3306`, database `homoeozen`, user `root`, empty password). You may override them via environment variables:
- `HOMOEOZEN_DB_HOST`
- `HOMOEOZEN_DB_PORT`
- `HOMOEOZEN_DB_NAME`
- `HOMOEOZEN_DB_USER`
- `HOMOEOZEN_DB_PASSWORD`

## 5. Create the Initial Administrator Account
Run the CLI-only seeding script from Command Prompt:
```bat
cd /d C:\xampp\htdocs\HomoeoZen
C:\xampp\php\php.exe backend\seed-admin.php admin@homoeozen.local YourStrongPass123
```

## 6. Verify & Run Locally
1. Open `http://localhost/HomoeoZen/backend/test-connection.php` — all tables should show `OK`.
2. Open `http://localhost/HomoeoZen/index.html` to browse the landing page.
3. Open `http://localhost/HomoeoZen/login.html` to sign in as an administrator or approved doctor.
