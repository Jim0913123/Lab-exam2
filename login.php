<?php
require_once 'security.php';
require_once 'db.php';

start_secure_session();
send_security_headers();

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$locked = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } elseif (is_ip_locked_out() || is_username_locked_out($username)) {
        $locked = true;
        $error = 'Account temporarily locked due to too many failed attempts. Try again in 1 minute.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        $authenticated = $user && password_verify($password, $user['password_hash']);

        record_login_attempt($username, $authenticated);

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
            $_SESSION['last_activity'] = time();
            csrf_token();

            log_activity('login', "User {$user['username']} logged in successfully.");
            header('Location: dashboard.php');
            exit();
        }

        $error = 'Invalid username or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Student Record Manager</title>
    <meta name="description" content="Admin login for student record management system">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>

<main id="main-content">
    <div class="card auth-card">
        <div class="card-header">
            <h2>Admin Login</h2>
        </div>

        <div class="card-body">
            <form method="POST" novalidate>
                <?php if ($locked): ?>
                    <div class="alert alert-error" role="alert"><?php echo h($error); ?></div>
                <?php elseif ($error !== ''): ?>
                    <div class="alert alert-error" role="alert"><?php echo h($error); ?></div>
                <?php elseif (isset($_GET['timeout'])): ?>
                    <div class="alert alert-warning" role="alert">Your session expired. Please log in again.</div>
                <?php elseif (isset($_GET['registered'])): ?>
                    <div class="alert alert-success" role="alert">Registration successful. Please log in.</div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="username" class="form-label">Username <span class="required" aria-hidden="true">*</span></label>
                    <input id="username" type="text" name="username" class="form-input" required maxlength="100" autocomplete="username" placeholder="Enter your username" aria-required="true">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password <span class="required" aria-hidden="true">*</span></label>
                    <input id="password" type="password" name="password" class="form-input" required autocomplete="current-password" placeholder="Enter your password" aria-required="true">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">Log in</button>
                </div>
            </form>
        </div>

        <div class="card-footer">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>
</main>

</body>
</html>
