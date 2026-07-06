<?php
require_once 'security.php';
require_once 'db.php';

require_login();
send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

start_secure_session();

$errors = [];
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!$id) {
    header('Location: dashboard.php');
    exit();
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $_SESSION['edit_errors'] = ['Invalid form token. Please try again.'];
    $_SESSION['edit_id'] = $id;
    header("Location: dashboard.php?edit={$id}");
    exit();
}

$student_id = trim($_POST['student_id'] ?? '');
$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$course = strtoupper(trim($_POST['course'] ?? ''));
$course_description = trim($_POST['course_description'] ?? '');

if ($student_id === '' || !preg_match('/^[A-Za-z0-9-]{3,50}$/', $student_id)) {
    $errors[] = 'Student ID is required and may contain only letters, numbers, and hyphens.';
}

if ($fullname === '' || strlen($fullname) > 100) {
    $errors[] = 'Full name is required and must be 100 characters or fewer.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = 'A valid email address is required.';
}

if ($course === '' || !preg_match('/^[A-Z0-9-]{2,20}$/', $course)) {
    $errors[] = 'Course code is required and may contain only letters, numbers, and hyphens.';
}

if (strlen($course_description) > 255) {
    $errors[] = 'Course description must be 255 characters or fewer.';
}

if ($errors) {
    $_SESSION['edit_errors'] = $errors;
    $_SESSION['edit_id'] = $id;
    header("Location: dashboard.php?edit={$id}");
    exit();
}

mysqli_begin_transaction($conn);

try {
    $course_id = null;
    $stmt = mysqli_prepare($conn, 'SELECT id FROM courses WHERE course_code = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $course);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $course_row = mysqli_fetch_assoc($result);

    if ($course_row) {
        $course_id = (int) $course_row['id'];

        if ($course_description !== '') {
            $stmt = mysqli_prepare($conn, 'UPDATE courses SET course_description = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'si', $course_description, $course_id);
            mysqli_stmt_execute($stmt);
        }
    } else {
        $stmt = mysqli_prepare($conn, 'INSERT INTO courses (course_code, course_description) VALUES (?, ?)');
        mysqli_stmt_bind_param($stmt, 'ss', $course, $course_description);
        mysqli_stmt_execute($stmt);
        $course_id = mysqli_insert_id($conn);
    }

    $stmt = mysqli_prepare($conn, 'UPDATE students SET student_id = ?, fullname = ?, email = ?, course_id = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'sssii', $student_id, $fullname, $email, $course_id, $id);
    mysqli_stmt_execute($stmt);

    mysqli_commit($conn);
    log_activity('edit_student', "Updated student ID {$student_id} ({$fullname}).");
    header('Location: dashboard.php');
    exit();
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($conn);
    error_log('Edit student failed: ' . $e->getMessage());
    $_SESSION['edit_errors'] = ['Unable to update the student record. Check for duplicate student ID or email.'];
    $_SESSION['edit_id'] = $id;
    header("Location: dashboard.php?edit={$id}");
    exit();
}
?>
