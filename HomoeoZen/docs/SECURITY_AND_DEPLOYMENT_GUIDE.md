# Security & Deployment Guide

## 1. Implemented Security Controls
- **SQL Injection Protection:** All database queries use PDO with `ATTR_EMULATE_PREPARES => false` and bound prepared statements.
- **Password Security:** Passwords are hashed with `password_hash(..., PASSWORD_DEFAULT)` and verified with `password_verify()`. Password reset tokens are stored as SHA-256 hashes with a 30-minute expiry and single-use `used_at` tracking.
- **Session & Role Authorization:** Sessions use `httponly`, `samesite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)` on login/password change, and a 30-minute idle timeout. `requireAuth()` re-validates `role` and doctor `approval_status` from MySQL on every protected API call.
- **CSRF Protection:** All `POST` forms and API mutations validate `sameOriginPost()` and per-session `csrf_token` (`X-CSRF-Token` header or form field).
- **XSS Protection:** Dynamic frontend rendering uses `document.createElement()` and `textContent` (no `innerHTML`).
- **Directory Protection:** `.htaccess` files deny direct web access to `config/`, `database/`, `includes/`, `storage/logs/`, `backend/helpers/`, and `backend/endpoints/`.

## 2. Production Deployment Checklist (Required Before Live Hosting)
1. **Enable HTTPS** and set `HOMOEOZEN_ENV=production` in your server environment.
2. **Use a dedicated least-privilege MySQL user** (never `root` with an empty password) via `HOMOEOZEN_DB_*` environment variables.
3. **Configure SMTP / transactional email** in `backend/forgot-password.php` (dev reset link output is disabled outside localhost/development).
4. **Add rate limiting / brute-force throttling** at the web server or application layer for `login.php`, `register.php`, and `forgot-password.php`.
5. **Remove or restrict `backend/test-connection.php`** (already blocked outside `development` + localhost).
6. **Verify all `[DEMO]` content** is replaced with reviewed, cited medical references before clinical exposure.
