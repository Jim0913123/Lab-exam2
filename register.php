<?php
require_once 'security.php';
require_once 'db.php';

start_secure_session();
send_security_headers();

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($username === '' || !preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3-30 characters and contain only letters, numbers, and underscores.';
    }

    $pw_error = validate_password_strength($password);
    if ($pw_error) {
        $errors[] = $pw_error;
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (strlen($username) > 100) {
        $errors[] = 'Username is too long.';
    }

    if (!$errors) {
        $stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE username = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_fetch_assoc($result)) {
            $errors[] = 'Username already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (username, password_hash) VALUES (?, ?)');
            mysqli_stmt_bind_param($stmt, 'ss', $username, $hash);
            mysqli_stmt_execute($stmt);

            log_activity('register', "New admin account created: {$username}");
            header('Location: login.php?registered=1');
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Student Record Manager</title>
    <meta name="description" content="Create a new admin account">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>

<main id="main-content">
    <div class="card auth-card">
        <div class="card-header">
            <h2>Register Admin</h2>
        </div>

        <div class="card-body">
            <form method="POST" novalidate>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo h($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="username" class="form-label">Username <span class="required" aria-hidden="true">*</span></label>
                    <input id="username" type="text" name="username" class="form-input" required maxlength="30" autocomplete="username" placeholder="e.g. jdoe" value="<?php echo h($_POST['username'] ?? ''); ?>" aria-required="true">
                    <div class="form-hint">3–30 characters, letters, numbers, underscores</div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password <span class="required" aria-hidden="true">*</span></label>
                    <input id="password" type="password" name="password" class="form-input" required autocomplete="new-password" placeholder="Min. 8 characters" aria-required="true" aria-describedby="password-hint">
                    <div id="password-hint" class="form-hint">At least 8 characters, one uppercase, one lowercase, one digit, and one special character</div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password <span class="required" aria-hidden="true">*</span></label>
                    <input id="confirm_password" type="password" name="confirm_password" class="form-input" required autocomplete="new-password" placeholder="Repeat password" aria-required="true">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">Create Account</button>
                </div>
            </form>
        </div>

        <div class="card-footer">
            <p>Already have an account? <a href="login.php">Log in</a></p>
        </div>
    </div>
</main>

</body>
</html>
