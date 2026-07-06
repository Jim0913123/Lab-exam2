# Developer Notes & Database Schema

Environment
- Set these environment variables for production or development as needed:
  - `DB_HOST` (default: `localhost`)
  - `DB_USER` (default: `root`)
  - `DB_PASS` (default: empty)
  - `DB_NAME` (default: `infosec_lab`)

Database schema (recommended)
```sql
CREATE TABLE courses (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_description VARCHAR(255) DEFAULT NULL
);

CREATE TABLE students (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL UNIQUE,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    course_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    CONSTRAINT fk_students_course FOREIGN KEY (course_id) REFERENCES courses (id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP()
);

CREATE TABLE login_attempts (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    success TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE activity_log (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    username VARCHAR(100) NOT NULL,
    action VARCHAR(50) NOT NULL,
    details VARCHAR(500) DEFAULT NULL,
    ip_address VARCHAR(45) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP()
);
```

Important developer notes
- All DB access uses the global `$conn` from `db.php` with `mysqli` prepared statements.
- Security helpers live in `security.php` — session setup, CSRF, password policy, login attempt tracking, and activity logging.
- Keep `SECURITY_REPORT.md` updated when making security-affecting changes.

Running locally
1. Create the database and run the SQL above (for example via phpMyAdmin or `mysql` CLI).
2. Configure env vars or edit `db.php` for local testing.
3. Start your Apache server and visit `/IT16LabExam2/login.php`.

Testing
- Manual test checklist:
  - Register a new admin and log in
  - Add, edit, and delete a student
  - Verify CSRF tokens are present in forms
  - Verify passwords are stored as hashes in `users.password_hash`
  - Check activity entries appear in `activity_log`
