# Troubleshooting & Final Testing Report

## 1. Troubleshooting Guide
- **`A database connection could not be established.` (HTTP 500):** Ensure MySQL is running in XAMPP and `database/schema.sql` has been imported. Check `storage/logs/php_error.log` for details.
- **`Could not open input file: backend\seed-admin.php`:** Run the command from inside `C:\xampp\htdocs\HomoeoZen` or pass the full path to `seed-admin.php`.
- **Redirected to `login.html?status=login_required` or `admin_required`:** Confirm you are signed in with an **approved** doctor account (for doctor pages) or an **admin** account (for `admin-dashboard.html`).
- **`Invalid CSRF token`:** Reload the page to fetch a fresh token from `backend/api.php?action=session` and ensure cookies are enabled for `localhost`.
- **Session expired:** After 30 minutes of inactivity, sign in again at `login.html`.

---

## 2. Final Testing Report

### A. Static & Code-Level QA Checks (Executed)
| Check | Result | Status |
| :--- | :--- | :--- |
| XSS Sink Scan (`innerHTML`) | `0` occurrences across all `.html` and `.js` files | **PASS** |
| SQL Injection Scan (`->query`/`->exec` interpolation) | `0` interpolated variables in PHP queries | **PASS** |
| PHP Header Hygiene | `0` PHP files with leading whitespace before `<?php` | **PASS** |
| Admin Catalog HTTP Method Guard | All 4 handlers in `admin_catalog.php` enforce `POST` (405 otherwise) | **PASS** |
| CSRF Header Coverage | All 9 `POST` `fetch()` calls include `X-CSRF-Token` | **PASS** |
| Static Link Integrity | `0` broken local `href`/`action`/`src` targets | **PASS** |

### B. Runtime XAMPP / MySQL / Browser Tests (Not Executed in Sandbox)
Live PHP/MySQL/browser execution was **not** performed in this build environment because `php` and `mysql` are not installed in the sandbox. Before production or final grading, execute the full runtime checklist in XAMPP:
1. Import `database/schema.sql` and verify `backend/test-connection.php` shows `OK` for all 14 tables.
2. Seed admin via `backend/seed-admin.php` and test registration, duplicate email, pending block, admin approval, login, logout, and password reset.
3. Test `medicines.html` search, category filters, pagination, and `medicine-details.html` (by slug and by ID).
4. Test `clinical-reference.html` disease/symptom search and history logging.
5. Test multi-doctor isolation on `dashboard.html` (bookmarks, private notes, profile, password change) and all CRUD operations on `admin-dashboard.html`.
6. Verify desktop (`1440px`), tablet (`768px`), mobile (`375px`), Bangla/English, and Dark/Light modes.
