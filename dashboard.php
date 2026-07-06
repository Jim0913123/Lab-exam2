<?php
require_once 'security.php';
require_once 'db.php';

require_login();
send_security_headers();
log_activity('view_dashboard', 'Viewed student dashboard.');

$result = null;
$student_count = 0;
$edit_student = null;
$edit_errors = [];
$auto_edit_id = null;

try {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT s.id, s.student_id, s.fullname, s.email, c.course_code, c.course_description
        FROM students s
        INNER JOIN courses c ON c.id = s.course_id
        ORDER BY s.id DESC'
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $count_result = mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM students');
    if ($count_result) {
        $student_count = (int)mysqli_fetch_assoc($count_result)['cnt'];
    }
} catch (mysqli_sql_exception $e) {
    $result = null;
}

start_secure_session();

// Handle session flash errors from edit_student.php POST
if (!empty($_SESSION['edit_errors'])) {
    $edit_errors = $_SESSION['edit_errors'];
    unset($_SESSION['edit_errors']);
}
if (!empty($_SESSION['edit_id'])) {
    $auto_edit_id = (int)$_SESSION['edit_id'];
    unset($_SESSION['edit_id']);
}
// If ?edit=X in URL (no-JS fallback or after error redirect)
if (!$auto_edit_id) {
    $edit_param = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($edit_param) {
        $auto_edit_id = $edit_param;
    }
}

// Load student data for modal if auto-open requested
if ($auto_edit_id) {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT s.id, s.student_id, s.fullname, s.email, c.course_code, c.course_description
        FROM students s
        INNER JOIN courses c ON c.id = s.course_id
        WHERE s.id = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'i', $auto_edit_id);
    mysqli_stmt_execute($stmt);
    $stmt_result = mysqli_stmt_get_result($stmt);
    $edit_student = mysqli_fetch_assoc($stmt_result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Student Record Manager</title>
    <meta name="description" content="Manage student records">
    <link rel="stylesheet" href="style.css">
</head>
<body<?php if ($auto_edit_id && $edit_student): ?> class="modal-open"<?php endif; ?>>

<a class="skip-link" href="#main-content">Skip to main content</a>

<nav class="navbar" aria-label="Main navigation">
    <div class="navbar-inner">
        <a href="dashboard.php" class="navbar-brand" aria-current="page">&#x1F393; SRM</a>
        <div class="navbar-links">
            <span class="nav-link" style="cursor:default;font-weight:600;color:var(--text)"><?php echo h($_SESSION['username']); ?></span>
            <a href="add_student.php" class="nav-link">+ Add</a>
            <a href="activity_log.php" class="nav-link">Activity</a>
            <a href="change_password.php" class="nav-link">Password</a>
            <a href="logout.php" class="nav-link nav-link-logout">Log out</a>
        </div>
    </div>
</nav>

<main id="main-content">
    <div class="wrapper">
        <div class="page-header">
            <h1>Dashboard</h1>
            <p>Welcome back, <?php echo h($_SESSION['username']); ?></p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $student_count; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">
                    <a href="add_student.php" style="color:var(--primary);text-decoration:none">+ Add</a>
                </div>
                <div class="stat-label">New Student</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Student Records</h3>
                <a href="add_student.php" class="btn btn-primary btn-sm">+ Add Student</a>
            </div>

            <div class="table-container">
                <table class="table-responsive" id="student-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Course</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) > 0):
                            while($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td data-label="Student ID"><?php echo h($row['student_id']); ?></td>
                            <td data-label="Full Name"><?php echo h($row['fullname']); ?></td>
                            <td data-label="Email"><?php echo h($row['email']); ?></td>
                            <td data-label="Course">
                                <?php echo h($row['course_code']); ?>
                                <?php if ($row['course_description']): ?>
                                <div style="font-size:0.75rem;color:var(--text-secondary)"><?php echo h($row['course_description']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions">
                                <div class="table-actions">
                                    <a href="?edit=<?php echo h((string) $row['id']); ?>"
                                        class="btn btn-sm btn-secondary btn-edit"
                                        data-id="<?php echo h((string) $row['id']); ?>"
                                        data-student-id="<?php echo h($row['student_id']); ?>"
                                        data-fullname="<?php echo h($row['fullname']); ?>"
                                        data-email="<?php echo h($row['email']); ?>"
                                        data-course="<?php echo h($row['course_code']); ?>"
                                        data-course-desc="<?php echo h($row['course_description'] ?? ''); ?>"
                                        aria-label="Edit <?php echo h($row['fullname']); ?>">
                                        Edit
                                    </a>
                                    <form method="POST" action="delete_student.php" class="form-inline" onsubmit="return confirm('Delete this student record?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">
                                        <input type="hidden" name="id" value="<?php echo h((string) $row['id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" aria-label="Delete <?php echo h($row['fullname']); ?>">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="5" class="table-empty">
                                <p>No student records found.</p>
                                <a href="add_student.php" class="btn btn-primary btn-sm mt-8">Add your first student</a>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- ========== EDIT MODAL ========== -->
<div class="modal-overlay" id="edit-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title"<?php if ($auto_edit_id && $edit_student): ?> style="display:flex"<?php endif; ?>>
    <div class="modal" role="document">
        <div class="modal-header">
            <h3 id="modal-title">Edit Student</h3>
            <button type="button" class="modal-close" id="modal-close-btn" aria-label="Close edit dialog">&times;</button>
        </div>

        <form method="POST" action="edit_student.php" novalidate>
            <div class="modal-body">
                <?php if (!empty($edit_errors)): ?>
                    <div class="alert alert-error" role="alert">
                        <?php foreach ($edit_errors as $err): ?>
                            <div><?php echo h($err); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">
                <input type="hidden" name="id" id="edit-id" value="<?php echo $edit_student ? h((string)$edit_student['id']) : ''; ?>">

                <div class="form-layout-grid">
                    <div class="form-group">
                        <label for="edit-student-id" class="form-label">Student ID <span class="required" aria-hidden="true">*</span></label>
                        <input id="edit-student-id" type="text" name="student_id" class="form-input" required maxlength="50" placeholder="e.g. 2024-0001" value="<?php echo $edit_student ? h($edit_student['student_id']) : ''; ?>" aria-required="true">
                        <div class="form-hint">Letters, numbers, and hyphens only</div>
                    </div>

                    <div class="form-group">
                        <label for="edit-fullname" class="form-label">Full Name <span class="required" aria-hidden="true">*</span></label>
                        <input id="edit-fullname" type="text" name="fullname" class="form-input" required maxlength="100" placeholder="e.g. Juan Dela Cruz" value="<?php echo $edit_student ? h($edit_student['fullname']) : ''; ?>" aria-required="true">
                    </div>

                    <div class="form-group">
                        <label for="edit-email" class="form-label">Email <span class="required" aria-hidden="true">*</span></label>
                        <input id="edit-email" type="email" name="email" class="form-input" required maxlength="100" placeholder="e.g. juan@example.com" value="<?php echo $edit_student ? h($edit_student['email']) : ''; ?>" aria-required="true">
                    </div>

                    <div class="form-group">
                        <label for="edit-course" class="form-label">Course Code <span class="required" aria-hidden="true">*</span></label>
                        <input id="edit-course" type="text" name="course" class="form-input" required maxlength="20" placeholder="e.g. BSIT" value="<?php echo $edit_student ? h($edit_student['course_code']) : ''; ?>" aria-required="true">
                        <div class="form-hint">Uppercase letters, numbers, hyphens (2–20 chars)</div>
                    </div>

                    <div class="form-group form-group-full">
                        <label for="edit-course-desc" class="form-label">Course Description</label>
                        <input id="edit-course-desc" type="text" name="course_description" class="form-input" maxlength="255" placeholder="e.g. Bachelor of Science in Information Technology" value="<?php echo $edit_student ? h($edit_student['course_description'] ?? '') : ''; ?>">
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="modal-cancel-btn">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    'use strict';

    const modal = document.getElementById('edit-modal');
    const closeBtn = document.getElementById('modal-close-btn');
    const cancelBtn = document.getElementById('modal-cancel-btn');

    const idField = document.getElementById('edit-id');
    const studentIdField = document.getElementById('edit-student-id');
    const fullnameField = document.getElementById('edit-fullname');
    const emailField = document.getElementById('edit-email');
    const courseField = document.getElementById('edit-course');
    const courseDescField = document.getElementById('edit-course-desc');

    const bodyEl = document.body;

    function openModal(data) {
        idField.value = data.id || '';
        studentIdField.value = data['student-id'] || '';
        fullnameField.value = data.fullname || '';
        emailField.value = data.email || '';
        courseField.value = data.course || '';
        courseDescField.value = data['course-desc'] || '';

        // Remove any old error alerts inside the modal
        const oldAlerts = modal.querySelectorAll('.alert');
        oldAlerts.forEach(function(a) { a.remove(); });

        modal.style.display = 'flex';
        bodyEl.classList.add('modal-open');
        studentIdField.focus();
    }

    function closeModal() {
        modal.style.display = '';
        bodyEl.classList.remove('modal-open');
        // Remove query param from URL without page reload
        var url = new URL(window.location);
        url.searchParams.delete('edit');
        window.history.replaceState({}, '', url);
    }

    // Close on overlay click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') {
            closeModal();
        }
    });

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);

    // All Edit links — intercept with modal, fall back to ?edit=X if JS fails
    document.querySelectorAll('.btn-edit').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            openModal({
                'id': link.getAttribute('data-id'),
                'student-id': link.getAttribute('data-student-id'),
                'fullname': link.getAttribute('data-fullname'),
                'email': link.getAttribute('data-email'),
                'course': link.getAttribute('data-course'),
                'course-desc': link.getAttribute('data-course-desc')
            });
        });
    });

    // If modal should auto-open (from ?edit=X or session flash), load data
    <?php if ($auto_edit_id && $edit_student): ?>
    // Modal already displayed via inline style; just focus first field
    studentIdField.focus();
    <?php elseif ($auto_edit_id && !$edit_student): ?>
    // Student not found — remove query param
    var url = new URL(window.location);
    url.searchParams.delete('edit');
    window.history.replaceState({}, '', url);
    <?php endif; ?>
})();
</script>

</body>
</html>
