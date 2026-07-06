<?php
require_once 'security.php';
require_once 'db.php';

require_login();
send_security_headers();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form token. Please try again.';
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

    if (!$errors) {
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

            $stmt = mysqli_prepare($conn, 'INSERT INTO students (student_id, fullname, email, course_id) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssi', $student_id, $fullname, $email, $course_id);
            mysqli_stmt_execute($stmt);

            mysqli_commit($conn);
            log_activity('add_student', "Added student {$student_id} ({$fullname}).");
            header('Location: dashboard.php');
            exit();
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            error_log('Add student failed: ' . $e->getMessage());
            $errors[] = 'Unable to save the student record. Check for duplicate student ID or email.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student — Student Record Manager</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>

<nav class="navbar" aria-label="Main navigation">
    <div class="navbar-inner">
        <a href="dashboard.php" class="navbar-brand">&#x1F393; SRM</a>
        <div class="navbar-links">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="logout.php" class="nav-link nav-link-logout">Log out</a>
        </div>
    </div>
</nav>

<main id="main-content">
    <div class="wrapper">
        <div class="page-header">
            <h2>Add Student</h2>
            <p><a href="dashboard.php">&larr; Back to dashboard</a></p>
        </div>

        <div class="card" style="max-width:720px">
            <div class="card-body">
                <form method="POST" novalidate>
                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-error" role="alert"><?php echo h($error); ?></div>
                    <?php endforeach; ?>
                    <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">

                    <div class="form-layout-grid">
                        <div class="form-group">
                            <label for="student_id" class="form-label">Student ID <span class="required" aria-hidden="true">*</span></label>
                            <input id="student_id" type="text" name="student_id" class="form-input" required maxlength="50" placeholder="e.g. 2024-0001" value="<?php echo h($_POST['student_id'] ?? ''); ?>" aria-required="true">
                            <div class="form-hint">Letters, numbers, and hyphens only</div>
                        </div>

                        <div class="form-group">
                            <label for="fullname" class="form-label">Full Name <span class="required" aria-hidden="true">*</span></label>
                            <input id="fullname" type="text" name="fullname" class="form-input" required maxlength="100" placeholder="e.g. Juan Dela Cruz" value="<?php echo h($_POST['fullname'] ?? ''); ?>" aria-required="true">
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">Email <span class="required" aria-hidden="true">*</span></label>
                            <input id="email" type="email" name="email" class="form-input" required maxlength="100" placeholder="e.g. juan@example.com" value="<?php echo h($_POST['email'] ?? ''); ?>" aria-required="true">
                        </div>

                        <div class="form-group">
                            <label for="course" class="form-label">Course Code <span class="required" aria-hidden="true">*</span></label>
                            <input id="course" type="text" name="course" class="form-input" required maxlength="20" placeholder="e.g. BSIT" value="<?php echo h($_POST['course'] ?? ''); ?>" aria-required="true">
                            <div class="form-hint">Uppercase letters, numbers, hyphens (2–20 chars)</div>
                        </div>

                        <div class="form-group form-group-full">
                            <label for="course_description" class="form-label">Course Description</label>
                            <input id="course_description" type="text" name="course_description" class="form-input" maxlength="255" placeholder="e.g. Bachelor of Science in Information Technology" value="<?php echo h($_POST['course_description'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Student</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

</body>
</html>
