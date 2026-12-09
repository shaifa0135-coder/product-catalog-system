# Doctor User Guide

## 1. Registration & Approval
1. Open `pages/register.html` and submit your professional details (minimum 8-character password).
2. New accounts start as **Pending** and require administrator approval before login is permitted.

## 2. Signing In & Password Reset
- Sign in at `login.html` after your account is approved.
- If you forget your password, click **Forgot Password?** (`pages/forgot-password.html`). On local XAMPP (`development` mode), a reset link is displayed directly for testing.
- Click **Logout** in the navbar (`backend/logout.php`) to securely end your session.

## 3. Medicine Library & Details
- Open `pages/medicines.html` to search medicines by English/Bangla name or source material, filter by category (`Plant Based`, `Mineral Based`, `Animal Based`), and browse paginated results.
- Click **View Reference →** to open `pages/medicine-details.html` for full bilingual details, traditional indications, related conditions/symptoms, precautions, contraindications, medical warnings, and reference sources.

## 4. Clinical Reference Aid
- Open `pages/clinical-reference.html` to search by condition name, symptom keyword, or multi-select symptom chips.
- **Important Medical Notice:** This tool is a reference aid only. It does **not** provide a definitive diagnosis or prescribe medicine. Always evaluate warning signs and refer for conventional medical care when indicated.

## 5. Doctor Dashboard, Bookmarks & Private Notes
- On `pages/medicine-details.html`, use **Save Reference** to bookmark a medicine and **Save Note / Delete Note** to manage private case notes.
- On `pages/dashboard.html`, view your stats, **Bookmarked Medicines**, **Recently Viewed Medicines**, **My Private Case Notes** (with inline Edit/Delete), **Doctor Profile**, and **Change Password**.
- Use **বাংলা / English** and **🌙 Dark / ☀️ Light** in any navbar; your preferences persist across pages.
