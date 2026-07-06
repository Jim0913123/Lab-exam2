<?php
require_once 'security.php';
require_once 'db.php';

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

$stmt = mysqli_prepare($conn, 'SELECT s.student_id, s.fullname FROM students s WHERE s.id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);

$stmt = mysqli_prepare($conn, 'DELETE FROM students WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);

if ($student) {
    log_activity('delete_student', "Deleted student {$student['student_id']} ({$student['fullname']}).");
}

header('Location: dashboard.php');
exit();
?>
