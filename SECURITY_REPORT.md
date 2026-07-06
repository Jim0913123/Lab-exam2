# Information Assurance and Security Lab Report

## 1. System Overview

The system is a PHP and MySQL web application for administrator login and student record management (CRUD). The application supports creating, reading, updating, and deleting student records through a authenticated dashboard interface.

The original application contained critical security vulnerabilities including SQL injection, plaintext password storage, missing access control, and no input validation. The secured version implements defense-in-depth across authentication, database interaction, input/output handling, session management, and operational procedures.

---

## 2. Vulnerability Assessment

### A. Application-Level Vulnerabilities

| # | Vulnerability | Description | Affected File(s) | Risk | Possible Impact |
|---|---|---|---|---|---|
| 1 | **SQL Injection in Login** | Username and password were concatenated directly into SQL queries, allowing attackers to bypass authentication by injecting SQL metacharacters. | `login.php` | Critical | Attackers could bypass login or extract user credentials from the database. |
| 2 | **SQL Injection in Add Student** | Student fields were inserted using raw `$_POST` values without parameterization, allowing injection into INSERT statements. | `add_student.php` | Critical | Attackers could modify, delete, or exfiltrate database records. |
| 3 | **SQL Injection in Delete Student** | Record ID from the URL (`$_GET`) was placed directly into a DELETE query without sanitization or parameterization. | `delete_student.php` | Critical | Attackers could delete arbitrary records or escalate to full database compromise. |
| 4 | **Plaintext Password Storage** | Admin password was stored as plaintext `admin123` in the database and SQL dump. | `infosec_lab.sql`, `login.php` | Critical | Database exposure immediately reveals credentials; password reuse risk across other services. |
| 5 | **Missing Password Hashing** | Login script compared raw user input against the plaintext database value with no hashing or verification function. | `login.php` | Critical | Credentials could not be safely stored or verified; no protection against credential theft. |
| 6 | **Cross-Site Scripting (XSS)** | Session username, student names, IDs, email addresses, and course data were echoed directly into HTML without escaping. | `dashboard.php` | High | Attackers could inject malicious scripts stored in the database, leading to session hijacking or data theft. |
| 7 | **Weak Session Management** | Session ID was never regenerated after login, and session cookies lacked `HttpOnly`, `Secure`, and `SameSite` attributes. | `login.php`, `logout.php` | High | Session fixation and hijacking attacks possible; cookies exposed to JavaScript and cross-site requests. |
| 8 | **Missing Access Control** | Add, delete, and dashboard pages did not verify authentication before processing requests. | `add_student.php`, `delete_student.php`, `dashboard.php` | High | Unauthenticated users could directly access or modify data by navigating to protected URLs. |
| 9 | **Missing CSRF Protection** | State-changing operations (add/delete) had no anti-CSRF tokens, making them vulnerable to cross-site request forgery. | `add_student.php`, `delete_student.php`, `dashboard.php` | High | A logged-in admin could be tricked into unknowingly adding or deleting records by visiting a crafted page. |
| 10 | **No Server-Side Validation** | Required fields, email format, student ID format, and field lengths were not validated on the server side. | `add_student.php`, `login.php` | Medium | Invalid, malicious, or oversized data could be stored, causing display issues or database errors. |
| 11 | **Poor Error Handling** | Database connection errors exposed low-level `mysqli_connect_error()` messages directly to users. | `db.php` | Medium | Attackers could learn database server details, table names, and connection parameters from error output. |
| 12 | **Hardcoded Database Credentials** | Database host, username, password, and database name were hardcoded as literal strings in the source code. | `db.php` | Medium | Credential reuse across environments; credentials exposed in version control or server file read. |
| 13 | **Insecure Direct Object Reference (IDOR)** | Delete action used student ID from URL parameters without verifying authorization or ownership. | `delete_student.php` | High | Any authenticated user could delete any student record by manipulating the ID in the URL. |
| 14 | **No Rate Limiting on Login** | No limit on failed login attempts, enabling brute-force password attacks. | `login.php` | High | Attackers could make unlimited password guesses until credentials are compromised. |

### B. Database-Level Vulnerabilities

| # | Vulnerability | Description | Affected File(s) | Risk | Possible Impact |
|---|---|---|---|---|---|
| 15 | **Data Redundancy** | Course description was stored in every student row, duplicating data across all records with the same course code. | `infosec_lab.sql` | Medium | Redundant storage; updating a course description required updating every student record. |
| 16 | **Poor Normalization** | Course code and description were stored directly in the `students` table instead of a separate `courses` table. | `infosec_lab.sql` | Medium | Data inconsistency risk; course descriptions could vary across student records. |
| 17 | **Missing Foreign Key Constraints** | No foreign key relationship existed between students and courses, allowing orphaned records. | `infosec_lab.sql` | Medium | Deleting a course would leave student records referencing non-existent courses. |
| 18 | **Missing Unique Constraints** | Username, student ID, and email fields lacked unique constraints, allowing duplicate entries. | `infosec_lab.sql` | Medium | Duplicate usernames, student IDs, and emails could cause authentication and lookup issues. |
| 19 | **No Audit Logging** | No table or mechanism to track who performed what action and when. | Project-wide | Medium | No forensic capability to investigate security incidents or data changes. |
| 20 | **No Backup Strategy** | No documented backup frequency, retention policy, storage location, or recovery procedure. | Project/database process | High | Complete data loss after corruption, accidental deletion, or server failure. |

---

## 3. Security Improvements

### Authentication Security

**Password Hashing with `password_hash()`:**
- Implemented `password_hash($password, PASSWORD_DEFAULT)` when storing new or updated passwords.
- Uses bcrypt algorithm with automatic cost factor, providing future-proof hashing.

```php
$hash = password_hash($password, PASSWORD_DEFAULT);
```

**Password Verification with `password_verify()`:**
- Replaced plaintext comparison with constant-time `password_verify()` to validate login credentials.
- Uses `password_needs_rehash()` to transparently upgrade hash algorithms when the cost factor changes.

```php
$authenticated = $user && password_verify($password, $user['password_hash']);
if ($authenticated && password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
    $new_hash = password_hash($password, PASSWORD_DEFAULT);
    // Update stored hash
}
```

**Strong Password Policy:**
- Added `validate_password_strength()` function enforcing minimum requirements:
  - Minimum 8 characters
  - At least one uppercase letter
  - At least one lowercase letter
  - At least one digit
  - At least one special character

**Login Attempt Limiting:**
- Added `login_attempts` table tracking each login attempt with username, IP address, and timestamp.
- `MAX_LOGIN_ATTEMPTS = 5` failed attempts within a 15-minute window triggers lockout.
- Separate IP-based and username-based lockout checks provide defense against distributed attacks.

```php
function is_ip_locked_out(): bool {
    // Count failed attempts from IP in the last 15 minutes
    // If >= 5, return true (locked)
}
```

### Database Security

**Prepared Statements (MySQLi):**
- All SQL queries replaced with parameterized prepared statements, eliminating SQL injection risk.
- Applied to SELECT, INSERT, UPDATE, and DELETE operations across all application files.

```php
$stmt = mysqli_prepare($conn, 'SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
```

**Secure Database Configuration:**
- MySQLi error reporting set to throw exceptions with `MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT`.
- Database credentials configured via environment variables with local fallbacks.
- Character set explicitly set to `utf8mb4`.

```php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_pass = getenv('DB_PASS') ?: '';
mysqli_set_charset($conn, 'utf8mb4');
```

### Input Security

**Server-Side Validation:**
- All input fields validated on the server before processing.
- Student ID: required, alphanumeric + hyphens, 3-50 characters.
- Full Name: required, max 100 characters.
- Email: validated with `FILTER_VALIDATE_EMAIL`, max 100 characters.
- Course Code: required, uppercase letters/numbers/hyphens, 2-20 characters.
- Course Description: max 255 characters.
- Username: alphanumeric + underscore, 3-30 characters.
- Integer IDs: validated with `FILTER_VALIDATE_INT`, minimum range 1.

```php
if ($student_id === '' || !preg_match('/^[A-Za-z0-9-]{3,50}$/', $student_id)) {
    $errors[] = 'Student ID validation failed.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = 'Invalid email address.';
}
```

### Output Security

**XSS Prevention with `htmlspecialchars()`:**
- All user-controlled data escaped before rendering in HTML.
- Wrapped in a reusable `h()` helper function for consistency.

```php
function h(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
// Usage:
echo h($row['fullname']);
echo h($_SESSION['username']);
```

### Session Security

**Secure Session Configuration:**
- Cookies configured with `HttpOnly=true`, `SameSite=Lax`, and `Secure` flag when using HTTPS.
- `session_set_cookie_params()` used before `session_start()`.

```php
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
```

**Session Regeneration After Login:**
- `session_regenerate_id(true)` called on successful authentication to prevent session fixation.

```php
session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = $user['username'];
```

**Session Timeout:**
- 30-minute inactivity timeout implemented in `require_login()`.
- Stale sessions are destroyed and user redirected to login page with timeout indicator.

```php
if (!empty($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT_SECONDS) {
    logout_user();
    header('Location: login.php?timeout=1');
    exit();
}
```

**Proper Logout:**
- Session array cleared with `$_SESSION = []`.
- Session cookie invalidated by setting expiration in the past.
- Session destroyed with `session_destroy()`.
- Activity logged before logout.

### Access Control

**Authentication Guard:**
- `require_login()` function checks for valid session before any protected page processes requests.
- Redirects unauthenticated users to the login page.
- Applied to `dashboard.php`, `add_student.php`, `edit_student.php`, `delete_student.php`, `activity_log.php`, `change_password.php`.

```php
function require_login(): void {
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
    // Check session timeout...
}
```

### CSRF Protection

**Token Generation and Verification:**
- `csrf_token()` generates a cryptographically secure random token stored in the session.
- `verify_csrf_token()` uses `hash_equals()` for constant-time comparison.
- Tokens applied to all POST forms: add, edit, delete, change password.

```php
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool {
    return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}
```

### Security Headers

Added `send_security_headers()` function that sends:
- `X-Content-Type-Options: nosniff` — prevents MIME type sniffing.
- `X-Frame-Options: DENY` — prevents clickjacking.
- `X-XSS-Protection: 1; mode=block` — enables browser XSS filter.
- `Referrer-Policy: strict-origin-when-cross-origin` — controls referrer information.
- `Strict-Transport-Security` — enables HSTS when accessed over HTTPS.

### Activity Logging

**Comprehensive Audit Trail:**
- `activity_log` table records user ID, username, action type, details, IP address, and timestamp.
- All significant actions logged: login, logout, register, add/edit/delete student, view dashboard, view activity log, change password.
- IP addresses captured via `X-Forwarded-For` header (for proxy environments) or `REMOTE_ADDR`.

### New Features Added

| Feature | File | Purpose |
|---|---|---|
| Edit Student | `edit_student.php` | Update existing student records with validation and CSRF protection |
| Change Password | `change_password.php` | Authenticated users can change their password with strength validation |
| Admin Registration | `register.php` | Create new admin accounts with password policy enforcement |
| Activity Log Viewer | `activity_log.php` | Paginated audit log browser for security monitoring |

---

## 4. Before and After Comparison

| Aspect | Before | After |
|---|---|---|
| **Password Storage** | Plaintext `admin123` in `users.password` | Bcrypt hash in `users.password_hash` |
| **SQL Queries** | Raw string concatenation | MySQLi prepared statements |
| **Password Verification** | `$password === $row['password']` | `password_verify($password, $user['password_hash'])` |
| **Output Escaping** | `echo $row['fullname']` (unescaped) | `echo h($row['fullname'])` via `htmlspecialchars()` |
| **Delete Operation** | GET request with URL ID parameter | POST request with CSRF token |
| **Authentication Check** | None on add/delete pages | `require_login()` on all protected pages |
| **Input Validation** | None | Required fields, format regex, type checks, length limits |
| **Session Lifecycle** | `session_start()` only | Regeneration after login, timeout check, secure cookies |
| **CSRF Protection** | None | Token-based verification on all POST forms |
| **Security Headers** | None | X-Frame-Options, X-Content-Type-Options, HSTS, Referrer-Policy |
| **Rate Limiting** | None | 5 failed attempts triggers 15-minute lockout |
| **Password Policy** | None | Min 8 chars, uppercase, lowercase, digit, special character |
| **Activity Logging** | None | Full audit trail of all user actions |
| **Course Data** | Duplicated per student row | Normalized `courses` table with foreign key |
| **Schema Constraints** | Primary keys only | Primary keys, unique keys, foreign keys, indexes |
| **Student Records** | Add + Delete only | Full CRUD: Add, Edit, Delete, View |

---

## 5. Database Improvements

### Normalization

The database was normalized from a single flat `students` table to a relational design:

**Original Schema (Flat):**
```
students(id, student_id, fullname, email, course, course_description)
```

**Normalized Schema:**
```
courses(id PK, course_code UNIQUE, course_description)
students(id PK, student_id UNIQUE, fullname, email, course_id FK -> courses.id)
users(id PK, username UNIQUE, password_hash, role)
login_attempts(id PK, username, ip_address, attempted_at, success)
activity_log(id PK, user_id, username, action, details, ip_address, created_at)
```

### Redundancy Removal
- Course description stored once in `courses` table instead of duplicated per student.
- Updating a course description in one place updates it for all associated students.

### Table Relationships
- `students.course_id` references `courses.id` via foreign key `fk_students_course`.
- `ON UPDATE CASCADE` ensures course ID changes propagate.
- `ON DELETE RESTRICT` prevents deleting courses that have associated students.

### Constraints Added
- **Primary keys** on all tables: `courses.id`, `students.id`, `users.id`, `login_attempts.id`, `activity_log.id`.
- **Unique keys**: `students.student_id`, `students.email`, `users.username`, `courses.course_code`.
- **Foreign key**: `students.course_id` → `courses.id`.
- **Indexes**: Foreign key columns, lookup columns (username, email, IP), and timestamp columns for performance.

### Updated Database Schema

```sql
CREATE TABLE courses (
    id int(11) NOT NULL AUTO_INCREMENT,
    course_code varchar(20) NOT NULL,
    course_description varchar(255) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_courses_code (course_code)
);

CREATE TABLE students (
    id int(11) NOT NULL AUTO_INCREMENT,
    student_id varchar(50) NOT NULL,
    fullname varchar(100) NOT NULL,
    email varchar(100) NOT NULL,
    course_id int(11) NOT NULL,
    created_at timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_student_id (student_id),
    UNIQUE KEY uq_students_email (email),
    KEY idx_students_course_id (course_id),
    CONSTRAINT fk_students_course FOREIGN KEY (course_id)
        REFERENCES courses (id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE users (
    id int(11) NOT NULL AUTO_INCREMENT,
    username varchar(100) NOT NULL,
    password_hash varchar(255) NOT NULL,
    role varchar(30) NOT NULL DEFAULT 'admin',
    created_at timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
);

CREATE TABLE login_attempts (
    id int(11) NOT NULL AUTO_INCREMENT,
    username varchar(100) NOT NULL,
    ip_address varchar(45) NOT NULL,
    attempted_at timestamp NOT NULL DEFAULT current_timestamp(),
    success tinyint(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_login_attempts_username (username),
    KEY idx_login_attempts_ip (ip_address),
    KEY idx_login_attempts_time (attempted_at)
);

CREATE TABLE activity_log (
    id int(11) NOT NULL AUTO_INCREMENT,
    user_id int(11) DEFAULT NULL,
    username varchar(100) NOT NULL,
    action varchar(50) NOT NULL,
    details varchar(500) DEFAULT NULL,
    ip_address varchar(45) NOT NULL,
    created_at timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    KEY idx_activity_log_user (user_id),
    KEY idx_activity_log_action (action),
    KEY idx_activity_log_time (created_at)
);
```

---

## 6. Backup and Recovery Proposal

### Backup Strategy

| Aspect | Configuration |
|---|---|
| **Frequency** | Full database backup daily; pre-deployment backup before any schema changes |
| **Tool** | `mysqldump --single-transaction --routines --triggers` |
| **Storage Location** | Local: directory outside web root (e.g., `/var/backups/infosec_lab/`); Off-site: encrypted cloud storage |
| **Retention** | Daily backups: 7 days; Weekly backups: 4 weeks; Monthly backups: 6 months |
| **Access Control** | Backup files readable by admin users only; off-site backups encrypted with GPG |

### Backup Command

```bash
mysqldump -u backup_user -p --single-transaction --routines --triggers infosec_lab > /var/backups/infosec_lab/infosec_lab_$(date +%Y-%m-%d).sql
```

### Recovery Procedure

1. **Preparation**: Put the application in maintenance mode to prevent writes during restore.
2. **Validation**: Identify the latest clean backup file. Verify checksum.
3. **Staging Restore**: Restore to a staging database first to verify data integrity.
4. **Verification**: Check users, students, courses, constraints, and login behavior in staging.
5. **Production Restore**: Restore the verified backup to production database.
6. **Post-Restore Testing**: Verify critical workflows — login, dashboard, add student, edit student, delete student, logout.
7. **Rollback Plan**: If restore introduces issues, restore the previous known-good backup.

### Recovery Testing

- Perform a test restore at least once per month.
- Document restore time, backup filename, SHA-256 checksum, and validation results.
- Simulate a data loss scenario annually to verify the complete recovery process.

---

## 7. Conclusion

### Major Vulnerabilities Discovered

The original system contained **20 distinct vulnerabilities** spanning application and database layers:

- **Critical (3):** SQL injection in all database operations, plaintext password storage, missing password hashing.
- **High (6):** XSS, weak session management, missing access control, missing CSRF protection, IDOR, no rate limiting.
- **Medium (11):** No input validation, poor error handling, hardcoded credentials, data redundancy, poor normalization, missing constraints, no audit logging, no backup strategy.

### Security Improvements Implemented

- **Prepared statements** eliminated all SQL injection vectors.
- **Bcrypt password hashing** with `password_hash()` and `password_verify()` secured credential storage.
- **Input validation** (required fields, formats, lengths, types) on all server-side endpoints.
- **Output escaping** via `htmlspecialchars()` prevented XSS attacks.
- **Session security** with regeneration, timeout, secure cookies, and proper logout.
- **Access control** guard on all protected pages.
- **CSRF protection** with cryptographically secure tokens on all state-changing forms.
- **Rate limiting** with 5-attempt lockout mitigated brute-force attacks.
- **Password strength policy** ensured credential resilience.
- **Activity logging** provided full audit trail for security monitoring.
- **Security headers** added defense-in-depth against common web attacks.
- **Database normalization** with foreign keys, unique constraints, and indexes improved data integrity.
- **Full CRUD** operations (Add, Edit, Delete, View) with consistent security controls.
- **Backup and recovery plan** ensured data resilience and business continuity.

### Lessons Learned

1. **Security must be layered** — no single control is sufficient. Defense-in-depth combines authentication, authorization, input validation, output encoding, and secure configuration.
2. **Database design affects security** — normalization, constraints, and proper relationships prevent data corruption and inconsistency that could lead to security weaknesses.
3. **Input validation is not optional** — every user-supplied value must be validated for type, format, length, and range before processing.
4. **Audit trails are essential** — activity logging enables incident investigation, user accountability, and detection of anomalous behavior.
5. **Rate limiting protects against automation** — brute-force and credential stuffing attacks are mitigated by limiting login attempts.
6. **Documentation is part of security** — a backup and recovery plan is only effective if documented, tested, and maintained.
