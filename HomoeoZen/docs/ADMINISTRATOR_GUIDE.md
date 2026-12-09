# Administrator Guide

## 1. Accessing the Admin Dashboard
1. Sign in at `login.html` using your seeded administrator credentials.
2. You will be redirected to `pages/admin-dashboard.html`. Non-admin users are automatically denied access by server-side `requireAuth('admin', $pdo)`.

## 2. Managing Doctor Registrations
- View live counts for **Registered Doctors** and **Pending Approvals** at the top of the dashboard.
- Filter the **Doctor Accounts & Approvals** table by `All`, `Pending`, `Approved`, or `Rejected`.
- Click **Approve** to grant a doctor access (updates `users.approval_status` and records `verified_by`/`verified_at` in `doctor_profiles`).
- Click **Reject** or **Delete** (confirmation required) to deny or remove an account.

## 3. Managing Medicines, Categories, Diseases & Symptoms
- **Medicines:** Use the **Medicine Reference Management** form to create or edit medicine entries by `slug`, set category (`plant`, `mineral`, `animal`), verification status (`demo` / `verified`), and bilingual summaries. Click **Edit** on any row to load it into the form, or **Delete** with confirmation.
- **Categories, Diseases & Symptoms:** Add or delete entries in the **Categories, Diseases & Symptoms** section.

## 4. Managing Reference Sources & Activity Logs
- **Reference Sources:** Attach source titles, authors/organizations, and verification status (`demo` / `verified`) to medicines.
- **Activity Logs:** Monitor recent registrations, logins, approvals, and catalog edits in the **Recent Activity Logs** table.
