# Student Record Manager (SRM)

Lightweight PHP + MySQL app to manage student records (admin interface).

Features
- Admin registration & login (hashed passwords)
- Dashboard with student list, add / edit / delete
- Activity audit log
- CSRF protection, server-side validation, prepared statements

Quick setup
1. Ensure a PHP + MySQL environment (XAMPP, WAMP, or similar).
2. Place this project in your web root (for example `htdocs/IT16LabExam2`).
3. Configure database credentials via environment variables or edit `db.php`:

   - `DB_HOST` (default: `localhost`)
   - `DB_USER` (default: `root`)
   - `DB_PASS` (default: empty)
   - `DB_NAME` (default: `infosec_lab`)

4. Create the database and tables (see `docs/DEVELOPER.md` for SQL schema).
5. Start the webserver and open `http://localhost/IT16LabExam2/login.php`.

Project structure (key files)
- `login.php`, `register.php` — authentication
- `dashboard.php` — protected list + inline edit modal
- `add_student.php`, `edit_student.php`, `delete_student.php` — CRUD
- `activity_log.php` — audit log viewer
- `change_password.php`, `logout.php` — account management
- `db.php`, `security.php` — DB + security helpers
- `style.css` — UI styles and tokens
- `SECURITY_REPORT.md` — full security assessment and fixes

Notes for deployment
- Serve over HTTPS to enable `Secure` cookies and HSTS.
- Do not commit production DB credentials to source control.
- Ensure the web root does not expose `.sql` dumps or backups.

If you want, I can generate a runnable SQL file and a short migration script next.
