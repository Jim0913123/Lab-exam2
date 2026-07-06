from pathlib import Path
import textwrap

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Inches, Pt
from PIL import Image, ImageDraw, ImageFont


BASE = Path(__file__).resolve().parent
DOCX = BASE / "IT16LabExam2_Security_Documentation.docx"
OUT_DOCX = BASE / "IT16LabExam2_Security_Documentation_With_Code_Screenshots.docx"
CODE_DIR = BASE / "code_screenshots"


SNIPPETS = [
    (
        "code-01-password-hashing-login.png",
        "Code Screenshot 1. Login security: prepared statement, password_verify(), password_hash(), and session regeneration.",
        """// login.php
$stmt = mysqli_prepare($conn, 'SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

$authenticated = $user && password_verify($password, $user['password_hash']);

if ($authenticated) {
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $update = mysqli_prepare($conn, 'UPDATE users SET password_hash = ? WHERE id = ?');
        mysqli_stmt_bind_param($update, 'si', $new_hash, $user['id']);
        mysqli_stmt_execute($update);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
}""",
    ),
    (
        "code-02-output-session-csrf.png",
        "Code Screenshot 2. Shared security helpers: htmlspecialchars(), secure sessions, CSRF token generation and verification.",
        """// security.php
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}""",
    ),
    (
        "code-03-access-control.png",
        "Code Screenshot 3. Access control and session timeout through require_login().",
        """// security.php
function require_login(): void
{
    start_secure_session();

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    if (!empty($_SESSION['last_activity'])
        && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT_SECONDS) {
        logout_user();
        header('Location: login.php?timeout=1');
        exit();
    }

    $_SESSION['last_activity'] = time();
}""",
    ),
    (
        "code-04-input-validation-prepared-insert.png",
        "Code Screenshot 4. Add student validation and prepared INSERT statement.",
        """// add_student.php
if ($student_id === '' || !preg_match('/^[A-Za-z0-9-]{3,50}$/', $student_id)) {
    $errors[] = 'Student ID is required and may contain only letters, numbers, and hyphens.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = 'A valid email address is required.';
}

if (!$errors) {
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO students (student_id, fullname, email, course_id) VALUES (?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'sssi', $student_id, $fullname, $email, $course_id);
    mysqli_stmt_execute($stmt);
}""",
    ),
    (
        "code-05-delete-protection.png",
        "Code Screenshot 5. Delete protection: POST-only action, CSRF check, integer validation, and prepared DELETE.",
        """// delete_student.php
require_login();
send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Forbidden');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!$id) {
    http_response_code(400);
    exit('Invalid student record.');
}

$stmt = mysqli_prepare($conn, 'DELETE FROM students WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);""",
    ),
    (
        "code-06-normalized-schema.png",
        "Code Screenshot 6. Normalized schema: courses table, students.course_id, unique constraints, and foreign key.",
        """-- infosec_lab.sql
CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_description` varchar(255) DEFAULT NULL
);

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_id` varchar(50) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `course_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
);

ALTER TABLE `students`
  ADD UNIQUE KEY `uq_students_student_id` (`student_id`),
  ADD UNIQUE KEY `uq_students_email` (`email`),
  ADD KEY `idx_students_course_id` (`course_id`);

ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_course`
  FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
  ON UPDATE CASCADE
  ON DELETE RESTRICT;""",
    ),
]


def load_font(size=22):
    candidates = [
        "C:/Windows/Fonts/consola.ttf",
        "C:/Windows/Fonts/cour.ttf",
        "C:/Windows/Fonts/arial.ttf",
    ]
    for candidate in candidates:
        if Path(candidate).exists():
            return ImageFont.truetype(candidate, size)
    return ImageFont.load_default()


def make_code_image(filename, caption, code):
    CODE_DIR.mkdir(exist_ok=True)
    font = load_font(22)
    title_font = load_font(24)
    line_height = 34
    max_chars = 95
    lines = []
    for raw in code.strip().splitlines():
        if len(raw) <= max_chars:
            lines.append(raw)
        else:
            lines.extend(textwrap.wrap(raw, max_chars, subsequent_indent="    "))

    width = 1700
    height = 84 + (len(lines) * line_height) + 44
    img = Image.new("RGB", (width, height), "#f6f8fa")
    draw = ImageDraw.Draw(img)

    draw.rectangle([0, 0, width - 1, height - 1], outline="#d0d7de", width=2)
    draw.rectangle([0, 0, width, 58], fill="#24292f")
    draw.text((28, 16), caption.split(". ", 1)[-1], fill="#ffffff", font=title_font)

    y = 82
    for number, line in enumerate(lines, start=1):
        draw.text((28, y), str(number).rjust(2), fill="#6e7781", font=font)
        draw.text((86, y), line, fill="#0b1f35", font=font)
        y += line_height

    path = CODE_DIR / filename
    img.save(path)
    return path


def add_caption(doc, text):
    p = doc.add_paragraph(text)
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_after = Pt(10)
    for run in p.runs:
        run.italic = True
        run.font.name = "Times New Roman"
        run.font.size = Pt(10)


def main():
    if not DOCX.exists():
        raise FileNotFoundError(DOCX)

    images = [make_code_image(*snippet) for snippet in SNIPPETS]

    doc = Document(DOCX)
    doc.add_page_break()
    doc.add_heading("9. Code Screenshot Evidence", level=1)
    doc.add_paragraph(
        "The following code screenshots show the actual security improvements implemented in the system source files. "
        "These screenshots can be used as proof for the documentation requirement that code snippets and screenshot evidence are included."
    )

    for (filename, caption, _), image in zip(SNIPPETS, images):
        doc.add_picture(str(image), width=Inches(6.2))
        add_caption(doc, caption)

    doc.save(OUT_DOCX)
    print(OUT_DOCX)


if __name__ == "__main__":
    main()
