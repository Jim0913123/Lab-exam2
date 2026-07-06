<?php
require_once 'security.php';
require_once 'db.php';

require_login();
send_security_headers();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form token. Please try again.';
    }

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $user_id = (int) $_SESSION['user_id'];

    $stmt = mysqli_prepare($conn, 'SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user || !password_verify($current_password, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    }

    $pw_error = validate_password_strength($new_password);
    if ($pw_error) {
        $errors[] = $pw_error;
    }

    if ($new_password !== $confirm_password) {
        $errors[] = 'New passwords do not match.';
    }

    if (!$errors) {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, 'UPDATE users SET password_hash = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $new_hash, $user_id);
        mysqli_stmt_execute($stmt);

        log_activity('change_password', 'User changed their password.');
        $success = 'Password changed successfully.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password — Student Record Manager</title>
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
            <h2>Change Password</h2>
            <p><a href="dashboard.php">&larr; Back to dashboard</a></p>
        </div>

        <div class="card" style="max-width:480px">
            <div class="card-body">
                <form method="POST" novalidate>
                    <?php foreach ($errors as $error): ?>
                        <div class="alert alert-error" role="alert"><?php echo h($error); ?></div>
                    <?php endforeach; ?>
                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success" role="alert"><?php echo h($success); ?></div>
                    <?php endif; ?>

                    <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token()); ?>">

                    <div class="form-group">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input id="current_password" type="password" name="current_password" class="form-input" required autocomplete="current-password" placeholder="Enter current password" aria-required="true">
                    </div>

                    <div class="form-group">
                        <label for="new_password" class="form-label">New Password</label>
                        <input id="new_password" type="password" name="new_password" class="form-input" required autocomplete="new-password" placeholder="Min. 8 characters" aria-required="true" aria-describedby="new-pw-hint">
                        <div id="new-pw-hint" class="form-hint">At least 8 characters, one uppercase, one lowercase, one digit, one special character</div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input id="confirm_password" type="password" name="confirm_password" class="form-input" required autocomplete="new-password" placeholder="Repeat new password" aria-required="true">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Change Password</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

</body>
</html>
