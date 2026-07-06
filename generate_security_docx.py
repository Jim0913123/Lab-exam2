from pathlib import Path

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_ALIGN_VERTICAL, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Inches, Pt, RGBColor


BASE = Path(__file__).resolve().parent
OUTPUT = BASE / "IT16LabExam2_Security_Documentation.docx"
SCREENSHOTS = BASE / "doc_screenshots"


def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), fill)
    tc_pr.append(shd)


def set_cell_margins(cell, top=100, start=100, bottom=100, end=100):
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for margin, value in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = tc_mar.find(qn(f"w:{margin}"))
        if node is None:
            node = OxmlElement(f"w:{margin}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(value))
        node.set(qn("w:type"), "dxa")


def set_table_borders(table, color="A6A6A6", size="4"):
    tbl_pr = table._tbl.tblPr
    borders = tbl_pr.first_child_found_in("w:tblBorders")
    if borders is None:
        borders = OxmlElement("w:tblBorders")
        tbl_pr.append(borders)
    for edge in ("top", "left", "bottom", "right", "insideH", "insideV"):
        tag = f"w:{edge}"
        element = borders.find(qn(tag))
        if element is None:
            element = OxmlElement(tag)
            borders.append(element)
        element.set(qn("w:val"), "single")
        element.set(qn("w:sz"), size)
        element.set(qn("w:space"), "0")
        element.set(qn("w:color"), color)


def style_cell_text(cell, bold=False, size=10):
    for paragraph in cell.paragraphs:
        paragraph.paragraph_format.space_after = Pt(0)
        paragraph.paragraph_format.line_spacing = 1.15
        for run in paragraph.runs:
            run.font.name = "Times New Roman"
            run.font.size = Pt(size)
            run.font.bold = bold


def add_table(doc, headers, rows, widths=None):
    table = doc.add_table(rows=1, cols=len(headers))
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    set_table_borders(table)

    for i, header in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = header
        set_cell_shading(cell, "E8EEF5")
        set_cell_margins(cell)
        cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
        style_cell_text(cell, bold=True, size=10)
        if widths:
            cell.width = widths[i]

    for row in rows:
        cells = table.add_row().cells
        for i, value in enumerate(row):
            cells[i].text = value
            set_cell_margins(cells[i])
            cells[i].vertical_alignment = WD_ALIGN_VERTICAL.CENTER
            style_cell_text(cells[i], size=10)
            if widths:
                cells[i].width = widths[i]

    doc.add_paragraph()
    return table


def add_code(doc, code):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Inches(0.25)
    p.paragraph_format.right_indent = Inches(0.15)
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after = Pt(8)
    p.paragraph_format.line_spacing = 1.0
    for line_number, line in enumerate(code.strip("\n").splitlines()):
        if line_number:
            p.add_run("\n")
        run = p.add_run(line)
        run.font.name = "Courier New"
        run.font.size = Pt(9)


def add_labeled_item(doc, label, value):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.line_spacing = 1.5
    r = p.add_run(f"{label}: ")
    r.bold = True
    p.add_run(value)


def add_bullets(doc, items):
    for item in items:
        p = doc.add_paragraph(style="List Bullet")
        p.paragraph_format.line_spacing = 1.5
        p.paragraph_format.space_after = Pt(3)
        p.add_run(item)


def add_numbered(doc, items):
    for item in items:
        p = doc.add_paragraph(style="List Number")
        p.paragraph_format.line_spacing = 1.5
        p.paragraph_format.space_after = Pt(3)
        p.add_run(item)


def add_screenshot(doc, filename, caption):
    path = SCREENSHOTS / filename
    if not path.exists():
        return
    doc.add_picture(str(path), width=Inches(6.1))
    cap = doc.add_paragraph(caption)
    cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    cap.paragraph_format.space_after = Pt(10)
    for run in cap.runs:
        run.italic = True
        run.font.size = Pt(10)


def apply_styles(doc):
    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = "Times New Roman"
    normal.font.size = Pt(12)
    normal.paragraph_format.line_spacing = 1.5
    normal.paragraph_format.space_after = Pt(6)

    for name, size, color in [
        ("Title", 18, "000000"),
        ("Heading 1", 16, "1F4D78"),
        ("Heading 2", 14, "1F4D78"),
        ("Heading 3", 12, "000000"),
    ]:
        style = styles[name]
        style.font.name = "Times New Roman"
        style.font.size = Pt(size)
        style.font.color.rgb = RGBColor.from_string(color)
        style.font.bold = True
        style.paragraph_format.line_spacing = 1.5
        style.paragraph_format.space_before = Pt(10)
        style.paragraph_format.space_after = Pt(6)

    for name in ("List Bullet", "List Number"):
        style = styles[name]
        style.font.name = "Times New Roman"
        style.font.size = Pt(12)
        style.paragraph_format.line_spacing = 1.5
        style.paragraph_format.space_after = Pt(3)


def build_doc():
    doc = Document()
    section = doc.sections[0]
    section.page_width = Cm(21.0)
    section.page_height = Cm(29.7)
    section.top_margin = Cm(2.54)
    section.bottom_margin = Cm(2.54)
    section.left_margin = Cm(2.54)
    section.right_margin = Cm(2.54)
    section.header_distance = Cm(1.25)
    section.footer_distance = Cm(1.25)
    apply_styles(doc)

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    title.paragraph_format.space_after = Pt(8)
    run = title.add_run("Information Assurance and Security 1\nLaboratory Examination 2 Documentation")
    run.bold = True
    run.font.name = "Times New Roman"
    run.font.size = Pt(18)

    subtitle = doc.add_paragraph()
    subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
    subtitle.paragraph_format.line_spacing = 1.5
    subtitle.add_run("System: Student Record Manager (PHP, CSS, MySQL)\n")
    subtitle.add_run("Prepared as Software Quality Assurance and Security Testing Documentation")

    doc.add_paragraph()
    add_labeled_item(doc, "Technology Stack", "HTML, CSS, PHP, MySQL/MariaDB")
    add_labeled_item(doc, "Local System Path", str(BASE))
    add_labeled_item(doc, "Default Test Account", "admin / admin123")

    doc.add_page_break()
    doc.add_heading("1. System Overview", level=1)
    doc.add_paragraph(
        "The Student Record Manager is a web-based information system used by an administrator to manage student records. "
        "The application provides administrator registration and login, a protected dashboard, student add/edit/delete functions, "
        "password management, and an activity log. The system was originally provided with intentionally insecure code so that "
        "security vulnerabilities could be identified, fixed, and documented."
    )
    doc.add_paragraph(
        "The improved version applies secure software development practices across authentication, database access, input validation, "
        "output handling, session management, access control, database design, and backup planning. The application now uses prepared "
        "statements, password hashing, CSRF tokens, secure session helpers, security headers, login attempt tracking, audit logging, "
        "and a normalized database schema."
    )

    doc.add_heading("Implemented Modules", level=2)
    add_bullets(doc, [
        "login.php and register.php for authentication and account creation.",
        "dashboard.php for protected student record viewing and inline edit access.",
        "add_student.php, edit_student.php, and delete_student.php for secured CRUD operations.",
        "change_password.php for authenticated password updates.",
        "activity_log.php for viewing audit events.",
        "security.php and db.php for shared security and database helper functions.",
        "infosec_lab.sql for the improved database schema.",
    ])

    doc.add_heading("2. Vulnerability Assessment", level=1)
    vulnerabilities = [
        ("SQL Injection in Login", "login.php", "Critical", "User input was concatenated into the login query, allowing authentication bypass or data extraction."),
        ("SQL Injection in Add Student", "add_student.php", "Critical", "Student form values were inserted directly into SQL, allowing malicious database commands."),
        ("SQL Injection in Delete Student", "delete_student.php", "Critical", "A URL ID parameter was placed directly in a DELETE statement, allowing record deletion or injection."),
        ("Plaintext Password Storage", "infosec_lab.sql, login.php", "Critical", "The admin password was stored as readable text, exposing credentials if the database leaked."),
        ("Missing Password Hashing", "login.php", "Critical", "The application compared raw passwords instead of using password_hash() and password_verify()."),
        ("Cross-Site Scripting", "dashboard.php", "High", "Database values and session values were displayed without htmlspecialchars(), allowing injected scripts."),
        ("Weak Session Management", "login.php, logout.php", "High", "The original session flow did not regenerate IDs after login and had limited cookie protection."),
        ("Missing Access Control", "add_student.php, delete_student.php, dashboard.php", "High", "Protected pages and actions could be accessed directly without consistent authentication checks."),
        ("Missing CSRF Protection", "add_student.php, edit_student.php, delete_student.php", "High", "State-changing requests lacked CSRF tokens, allowing forced actions from another website."),
        ("No Server-Side Validation", "add_student.php, register.php, change_password.php", "Medium", "Required fields, email format, IDs, and lengths were not consistently validated."),
        ("Poor Error Handling", "db.php", "Medium", "Raw database errors could reveal implementation details to users."),
        ("Hardcoded Database Credentials", "db.php", "Medium", "Credentials were fixed in source code instead of being configurable per environment."),
        ("Insecure Direct Object Reference", "delete_student.php, edit_student.php", "High", "Record IDs could be manipulated to act on arbitrary student records."),
        ("No Login Attempt Limiting", "login.php", "High", "Attackers could repeatedly guess passwords without lockout or tracking."),
        ("Data Redundancy", "infosec_lab.sql", "Medium", "Course descriptions were repeated in student rows, causing duplication and update anomalies."),
        ("Poor Normalization", "infosec_lab.sql", "Medium", "Course data was not separated into its own table."),
        ("Missing Foreign Keys", "infosec_lab.sql", "Medium", "Student records were not relationally tied to valid course rows."),
        ("Missing Unique Constraints", "infosec_lab.sql", "Medium", "Duplicate usernames, student IDs, and emails could be stored."),
        ("No Audit Logging", "Project-wide", "Medium", "There was no record of who performed important actions."),
        ("No Backup Strategy", "Database process", "High", "There was no documented recovery plan for accidental deletion, corruption, or server failure."),
    ]
    for index, (name, files, risk, impact) in enumerate(vulnerabilities, start=1):
        doc.add_heading(f"{index}. {name}", level=3)
        add_labeled_item(doc, "Affected File(s)", files)
        add_labeled_item(doc, "Risk Level", risk)
        add_labeled_item(doc, "Description", impact)
        add_labeled_item(doc, "Possible Impact", "Unauthorized access, data loss, data tampering, credential theft, or reduced system availability depending on the vulnerability.")
        add_labeled_item(doc, "Screenshot Evidence", "See the screenshot proof section and code evidence included in this document.")

    doc.add_heading("3. Security Improvements", level=1)
    doc.add_heading("Authentication Security", level=2)
    add_bullets(doc, [
        "Passwords are stored using bcrypt-compatible hashes generated with password_hash().",
        "Login validation uses password_verify() instead of plaintext comparison.",
        "password_needs_rehash() is used to upgrade stored hashes when PHP's password defaults change.",
        "A strong password policy checks length, uppercase letters, lowercase letters, numbers, and special characters.",
        "Login attempts are recorded and excessive failed attempts are temporarily locked out.",
    ])
    add_code(doc, """if ($user && password_verify($password, $user['password_hash'])) {
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        // update stored hash
    }
    session_regenerate_id(true);
}""")

    doc.add_heading("Database Security", level=2)
    add_bullets(doc, [
        "Vulnerable SQL strings were replaced by MySQLi prepared statements.",
        "Database connection errors are logged server-side instead of exposing details to users.",
        "Database credentials can be loaded from environment variables.",
        "The database connection uses utf8mb4 character encoding.",
    ])
    add_code(doc, """$stmt = mysqli_prepare($conn, 'SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);""")

    doc.add_heading("Input and Output Security", level=2)
    add_bullets(doc, [
        "Required fields are validated before database operations.",
        "Email addresses use FILTER_VALIDATE_EMAIL.",
        "Student IDs, course codes, and integer IDs are checked for valid format and range.",
        "All user-controlled output is escaped through a helper that calls htmlspecialchars().",
    ])
    add_code(doc, """function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}""")

    doc.add_heading("Session, Access Control, and CSRF", level=2)
    add_bullets(doc, [
        "Protected pages call require_login() before processing requests.",
        "Sessions expire after inactivity and are destroyed during logout.",
        "Session cookies are configured with HttpOnly and SameSite=Lax; Secure is enabled on HTTPS.",
        "CSRF tokens are generated with random_bytes() and verified with hash_equals().",
        "Delete and edit actions require POST requests with valid CSRF tokens.",
    ])
    add_code(doc, """if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Forbidden');
}""")

    doc.add_heading("Security Headers and Activity Logging", level=2)
    add_bullets(doc, [
        "Security headers help reduce clickjacking, MIME sniffing, and referrer leakage.",
        "Activity logging records user ID, username, action, details, IP address, and timestamp.",
        "The activity log supports incident investigation and accountability.",
    ])

    doc.add_heading("4. Before and After Comparison", level=1)
    add_table(doc, ["Area", "Before", "After"], [
        ("Password Storage", "Plaintext password in users.password", "Bcrypt hash in users.password_hash"),
        ("Login Verification", "Raw password comparison", "password_verify()"),
        ("SQL Queries", "String concatenation", "Prepared statements"),
        ("Output Rendering", "Unescaped echo statements", "htmlspecialchars() through h() helper"),
        ("Delete Action", "GET request with ID in URL", "POST request with CSRF token"),
        ("Access Control", "Direct access possible", "require_login() on protected pages"),
        ("Validation", "No server-side validation", "Required, format, length, and type validation"),
        ("Sessions", "Basic session_start()", "Regeneration, timeout, secure cookie params"),
        ("Brute Force Defense", "Unlimited login attempts", "Failed attempt tracking and lockout"),
        ("Audit Trail", "No logs", "activity_log table and viewer"),
        ("Database Design", "Course data repeated in students", "Normalized courses table with foreign key"),
        ("Backup Planning", "No recovery plan", "Daily backups, retention, restore testing"),
    ], widths=[Inches(1.55), Inches(2.25), Inches(2.45)])

    doc.add_heading("5. Database Improvements", level=1)
    doc.add_paragraph(
        "The original database stored course code and course description directly in the students table. This created redundancy because the same course description could appear many times. "
        "The improved schema separates course data into a courses table and stores only course_id in the students table."
    )
    add_bullets(doc, [
        "courses.id is the primary key for course records.",
        "courses.course_code is unique to prevent duplicate course definitions.",
        "students.course_id references courses.id using the fk_students_course foreign key.",
        "students.student_id and students.email are unique.",
        "users.username is unique and users.password_hash stores the hashed credential.",
        "login_attempts tracks failed and successful login attempts.",
        "activity_log stores security-relevant user actions.",
    ])
    add_code(doc, """CREATE TABLE students (
    id int(11) NOT NULL AUTO_INCREMENT,
    student_id varchar(50) NOT NULL,
    fullname varchar(100) NOT NULL,
    email varchar(100) NOT NULL,
    course_id int(11) NOT NULL,
    created_at timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_student_id (student_id),
    UNIQUE KEY uq_students_email (email),
    CONSTRAINT fk_students_course FOREIGN KEY (course_id)
        REFERENCES courses (id) ON UPDATE CASCADE ON DELETE RESTRICT
);""")

    doc.add_heading("6. Backup and Recovery Proposal", level=1)
    add_table(doc, ["Backup Area", "Recommendation"], [
        ("Frequency", "Create a full database backup daily and before every deployment or schema change."),
        ("Tool", "Use mysqldump with --single-transaction, --routines, and --triggers."),
        ("Local Storage", "Store local backups outside the web root, such as C:/xampp1/backups/infosec_lab/."),
        ("Off-Site Storage", "Store an encrypted copy in cloud storage or an external secure drive."),
        ("Retention", "Keep daily backups for 7 days, weekly backups for 4 weeks, and monthly backups for 6 months."),
        ("Access Control", "Restrict backup access to administrators only and do not expose backups through the web server."),
    ], widths=[Inches(1.8), Inches(4.45)])
    doc.add_heading("Recovery Procedure", level=2)
    add_numbered(doc, [
        "Put the application into maintenance mode to prevent new writes.",
        "Identify the latest clean backup and verify its checksum.",
        "Restore the backup to a staging database first.",
        "Verify login, student records, course relationships, and constraints.",
        "Restore the verified backup to production.",
        "Test login, dashboard viewing, add student, edit student, delete student, activity log, and logout.",
        "Document the restore date, backup filename, restore time, and validation result.",
    ])
    add_code(doc, "mysqldump -u backup_user -p --single-transaction --routines --triggers infosec_lab > infosec_lab_YYYY-MM-DD.sql")

    doc.add_heading("7. Screenshot Proof", level=1)
    doc.add_paragraph(
        "The following screenshots were captured from the local system at http://localhost/IT16LabExam2. They show the working secured interface and selected security features."
    )
    add_screenshot(doc, "01-login.png", "Figure 1. Login page with administrator authentication form.")
    add_screenshot(doc, "02-dashboard.png", "Figure 2. Protected dashboard after successful authentication.")
    add_screenshot(doc, "03-add-student.png", "Figure 3. Add student form with server-side protected workflow.")
    add_screenshot(doc, "04-dashboard-with-record.png", "Figure 4. Dashboard student list after adding a sample record.")
    add_screenshot(doc, "05-activity-log.png", "Figure 5. Activity log page for security monitoring and audit review.")

    doc.add_heading("8. Conclusion", level=1)
    doc.add_paragraph(
        "The assessment identified major weaknesses in the original PHP-MySQL system, including SQL injection, plaintext passwords, missing password hashing, XSS, weak session management, missing CSRF protection, missing access control, poor validation, redundant database design, and lack of a backup plan."
    )
    doc.add_paragraph(
        "The improved system applies secure controls required by the laboratory examination: password_hash(), password_verify(), prepared statements, input validation, htmlspecialchars() output escaping, stronger sessions, authorization checks, normalized database tables, foreign keys, activity logging, login attempt limitation, and a backup and recovery strategy."
    )
    doc.add_paragraph(
        "The main lesson learned is that security must be built into every layer of a web system. A secure application requires safe code, strong database design, careful session handling, operational logging, and a tested recovery process."
    )

    doc.save(OUTPUT)
    return OUTPUT


if __name__ == "__main__":
    print(build_doc())
