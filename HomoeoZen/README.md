# HomoeoZen — Bilingual Homeopathic Reference Platform

HomoeoZen is a PHP 8 / MySQL (XAMPP) web application designed for approved homeopathic doctors and administrators, featuring a bilingual (English / বাংলা) glassmorphism interface, dark/light mode, a dynamic medicine reference library, a clinical disease/symptom reference aid, doctor workspace (bookmarks, private notes, profile), and an administrator management dashboard.

## Project Structure

- `index.html`, `login.html` — Public landing and authentication pages
- `pages/` — Application pages (`register.html`, `forgot-password.html`, `reset-password.html`, `medicines.html`, `medicine-details.html`, `clinical-reference.html`, `dashboard.html`, `admin-dashboard.html`)
- `assets/css/style.css`, `assets/js/script.js` — Shared sky-blue glassmorphism styles, dark mode, and bilingual toggle
- `config/` — Separated application and database configuration (`app.php`, `database.php`, `.htaccess`)
- `database/schema.sql` — Complete 14-table MySQL/MariaDB schema and `[DEMO]` seed records
- `backend/` — PHP entry points (`api.php`, `bootstrap.php`, `login.php`, `register.php`, `logout.php`, `forgot-password.php`, `reset-password.php`, `seed-admin.php`, `test-connection.php`)
- `backend/helpers/` — Reusable error handler, response, auth/CSRF, and validation modules
- `backend/endpoints/` — Modular API handlers (`medicines.php`, `doctor.php`, `admin.php`, `admin_catalog.php`, `clinical_reference.php`, `profile.php`)
- `includes/` — Reusable PHP layout partials (`header.php`, `navbar.php`, `footer.php`)
- `docs/` — Complete setup, user, admin, security, deployment, troubleshooting, and testing guides

## Documentation Index

1. [XAMPP Setup & Local Execution Guide](docs/XAMPP_AND_EXECUTION_GUIDE.md)
2. [Administrator Guide](docs/ADMINISTRATOR_GUIDE.md)
3. [Doctor User Guide](docs/DOCTOR_USER_GUIDE.md)
4. [Security & Deployment Guide](docs/SECURITY_AND_DEPLOYMENT_GUIDE.md)
5. [Troubleshooting & Final Testing Report](docs/TROUBLESHOOTING_AND_TESTING_REPORT.md)
