<?php
/**
 * Authentication: secure session, login, "remember me", CSRF and roles.
 * Include this file at the TOP of every page (before any HTML).
 */

require_once __DIR__ . '/config/database.php';

const REMEMBER_COOKIE = 'lms_remember';
const ACTIVE_COOKIE   = 'lms_active';   // time of the last request

// Project URL, e.g. "/library/", so redirects work from any folder
$projectDir = str_replace('\\', '/', realpath(__DIR__));
$serverRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
define('BASE_URL', rtrim(substr($projectDir, strlen($serverRoot)), '/') . '/');

/* ---------- Helpers ---------- */

// Escape text before printing it in HTML
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Go to another page of the project and stop
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Create or delete a cookie with safe options
function set_app_cookie(string $name, string $value, int $expires): void
{
    setcookie($name, $value, [
        'expires'  => $expires,
        'path'     => BASE_URL,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/* ---------- Session ---------- */

function start_secure_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '3600');

    session_name('LMSSESSID');
    session_set_cookie_params([
        'lifetime' => 0, // ends when the browser closes
        'path'     => BASE_URL,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Remove all login data and cookies, then start a clean session
function end_login(): void
{
    $_SESSION = [];
    session_regenerate_id(true);

    set_app_cookie(REMEMBER_COOKIE, '', time() - 3600);
    set_app_cookie(ACTIVE_COOKIE, '', time() - 3600);
    unset($_COOKIE[REMEMBER_COOKIE], $_COOKIE[ACTIVE_COOKIE]);
}

/* ---------- Users ---------- */

function find_user_by_id(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function find_user_by_username(mysqli $conn, string $username): ?array
{
    $stmt = $conn->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Save user details in the session (never the password)
function store_user_in_session(array $user): void
{
    $_SESSION['user_id']         = (int) $user['user_id'];
    $_SESSION['username']        = $user['username'];
    $_SESSION['full_name']       = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_type']       = $user['user_type'];
    $_SESSION['member_id']       = $user['member_id'];
    $_SESSION['profile_picture'] = $user['profile_picture'];
}

function touch_activity(): void
{
    $_SESSION['last_activity'] = time();
    set_app_cookie(ACTIVE_COOKIE, (string) time(), 0);
}

/* ---------- Remember me ---------- */

// The signature includes the password hash, so changing the password cancels the cookie
function remember_signature(array $user, int $expires): string
{
    $data = $user['user_id'] . '|' . $expires . '|' . $user['password'];
    return hash_hmac('sha256', $data, APP_KEY);
}

function set_remember_cookie(array $user): void
{
    $expires = time() + REMEMBER_DURATION;
    $value   = $user['user_id'] . ':' . $expires . ':' . remember_signature($user, $expires);
    set_app_cookie(REMEMBER_COOKIE, $value, $expires);
}

function restore_remembered_user(mysqli $conn): void
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($cookie) || $cookie === '') {
        return;
    }

    $parts = explode(':', $cookie);
    if (count($parts) === 3 && (int) $parts[1] > time()) {
        $user = find_user_by_id($conn, (int) $parts[0]);

        if ($user && $user['user_status'] === 'active'
            && hash_equals(remember_signature($user, (int) $parts[1]), $parts[2])) {
            session_regenerate_id(true);
            store_user_in_session($user);
            touch_activity();
            return;
        }
    }

    end_login(); // the cookie is invalid or expired
}

/* ---------- Login and roles ---------- */

// Returns null on success, or an error message
function login_user(mysqli $conn, string $username, string $password, bool $remember): ?string
{
    $username = trim($username);

    if ($username === '' || $password === '') {
        return 'Please enter your username and password.';
    }
    if (strlen($username) > 50 || strlen($password) > 72) {
        return 'Invalid username or password.';
    }

    $user = find_user_by_username($conn, $username);

    if (!$user || !password_verify($password, $user['password'])) {
        return 'Invalid username or password.';
    }
    if ($user['user_status'] !== 'active') {
        return 'Your account is not active. Contact the administrator.';
    }

    end_login();                  // clear any old login
    session_regenerate_id(true);  // prevents session fixation
    store_user_in_session($user);
    touch_activity();

    if ($remember) {
        set_remember_cookie($user);
    }
    return null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function dashboard_path(): string
{
    return ($_SESSION['user_type'] ?? '') === 'admin'
        ? 'admin/dashboard.php'
        : 'user/dashboard.php';
}

function require_login(): void
{
    global $sessionExpired;

    if (!is_logged_in()) {
        redirect('login.php' . ($sessionExpired ? '?expired=1' : ''));
    }
}

// Example: require_role('admin');
function require_role(string $role): void
{
    require_login();

    if ($_SESSION['user_type'] !== $role) {
        http_response_code(403);
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Access Denied</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/style.css">
</head>
<body>
    <div class="modal-box" style="margin:auto; text-align:center; border:1px solid #d9e2ea;">
        <h1 style="color:#b42318;">403 - Access Denied</h1>
        <p style="margin:15px 0 20px;">You do not have permission to view this page.</p>
        <a class="btn btn-primary" href="<?= e(BASE_URL . dashboard_path()) ?>">Back to Dashboard</a>
    </div>
</body>
</html>
        <?php
        exit;
    }
}

/* ---------- CSRF protection ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Put this inside every POST form
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// Call this before processing any POST data
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';

    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

/* ---------- Runs on every page ---------- */

start_secure_session();

$sessionExpired = false;
$lastActivity   = (int) ($_SESSION['last_activity'] ?? $_COOKIE[ACTIVE_COOKIE] ?? 0);

if ($lastActivity > 0 && time() - $lastActivity > SESSION_TIMEOUT) {
    end_login(); // 15 minutes without activity
    $sessionExpired = true;
} elseif (is_logged_in()) {
    // Check the database again in case the user was deleted, disabled or changed
    $currentUser = find_user_by_id($conn, $_SESSION['user_id']);

    if ($currentUser && $currentUser['user_status'] === 'active') {
        store_user_in_session($currentUser);
        touch_activity();
    } else {
        end_login();
    }
} else {
    restore_remembered_user($conn);
}