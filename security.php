<?php
const SESSION_TIMEOUT_SECONDS = 1800;
const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_ATTEMPT_WINDOW = 900;
const LOCKOUT_DURATION = 60;

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function get_client_ip(): string
{
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function is_ip_locked_out(): bool
{
    global $conn;
    if (!$conn) { require_once 'db.php'; }
    try {
        $ip = get_client_ip();
        $window_start = date('Y-m-d H:i:s', time() - LOCKOUT_DURATION);
        $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM login_attempts WHERE ip_address = ? AND attempted_at >= ? AND success = 0');
        mysqli_stmt_bind_param($stmt, 'ss', $ip, $window_start);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        return (int)($row['cnt'] ?? 0) >= MAX_LOGIN_ATTEMPTS;
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}

function is_username_locked_out(string $username): bool
{
    global $conn;
    if (!$conn) { require_once 'db.php'; }
    try {
        $window_start = date('Y-m-d H:i:s', time() - LOCKOUT_DURATION);
        $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM login_attempts WHERE username = ? AND attempted_at >= ? AND success = 0');
        mysqli_stmt_bind_param($stmt, 'ss', $username, $window_start);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        return (int)($row['cnt'] ?? 0) >= MAX_LOGIN_ATTEMPTS;
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}

function record_login_attempt(string $username, bool $success): void
{
    global $conn;
    if (!$conn) { require_once 'db.php'; }
    try {
        $ip = get_client_ip();
        $success_int = (int)$success;
        $stmt = mysqli_prepare($conn, 'INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'ssi', $username, $ip, $success_int);
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        error_log('Failed to record login attempt: ' . $e->getMessage());
    }
}

function require_login(): void
{
    start_secure_session();

    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    if (!empty($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT_SECONDS) {
        logout_user();
        header('Location: login.php?timeout=1');
        exit();
    }

    $_SESSION['last_activity'] = time();
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function csrf_token(): string
{
    start_secure_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function log_activity(string $action, ?string $details = null): void
{
    global $conn;
    if (!$conn) { require_once 'db.php'; }
    start_secure_session();

    try {
        $user_id = $_SESSION['user_id'] ?? null;
        $username = $_SESSION['username'] ?? 'unknown';
        $ip = get_client_ip();

        if ($details !== null && strlen($details) > 500) {
            $details = substr($details, 0, 497) . '...';
        }

        $stmt = mysqli_prepare($conn, 'INSERT INTO activity_log (user_id, username, action, details, ip_address) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'issss', $user_id, $username, $action, $details, $ip);
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        error_log('Failed to log activity: ' . $e->getMessage());
    }
}

function validate_password_strength(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one digit.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must contain at least one special character.';
    }
    return null;
}

function is_strong_password(string $password): bool
{
    return validate_password_strength($password) === null;
}
?>
