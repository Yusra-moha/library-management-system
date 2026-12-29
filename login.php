<?php
/** Login page with remember me. */
require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path());
}

$error = '';
$username = '';
$message = '';

if ($sessionExpired || isset($_GET['expired'])) {
    $message = 'Your session expired. Please log in again.';
} elseif (isset($_GET['logged_out'])) {
    $message = 'You have logged out.';
} elseif (isset($_GET['registered'])) {
    $message = 'Account created. You can now log in.';
} elseif (isset($_GET['forgot'])) {
    // No insecure reset: the administrator verifies the person first
    $message = 'To reset your password, visit the library administrator so your identity can be checked.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $error = login_user($conn, $username, $password, isset($_POST['remember']));

    if ($error === null) {
        redirect(dashboard_path());
    }
    $message = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Library</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f1f3f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 15px; }
        .box { background: #fff; width: 100%; max-width: 380px; padding: 28px; border-radius: 10px; border-top: 6px solid #0b1f4d; }
        h2 { color: #0b1f4d; text-align: center; }
        label { display: block; margin-top: 12px; }
        input[type=text], input[type=password] { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #bbb; border-radius: 5px; }
        button[type=submit] { width: 100%; padding: 11px; margin-top: 16px; background: #0b1f4d; color: #fff; border: 0; border-radius: 5px; cursor: pointer; }
        a { color: #16306e; }
        .error { color: #b00020; }
        .info { color: #16306e; background: #f1f3f6; padding: 8px; }
    </style>
</head>
<body>
<div class="box">
    <h2>Library Login</h2>

    <?php if ($message): ?><p class="info"><?= e($message) ?></p><?php endif; ?>
    <p class="error" id="error"><?= e($error) ?></p>

    <form method="post" action="login.php" id="loginForm" novalidate>
        <?= csrf_field() ?>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" maxlength="50" value="<?= e($username) ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" maxlength="72" required>

        <label><input type="checkbox" id="show"> Show password</label>
        <label><input type="checkbox" name="remember"> Remember me</label>

        <button type="submit">Login</button>
    </form>

    <p><a href="register.php">Sign up</a> | <a href="login.php?forgot=1">Forgot password?</a></p>
    <p><a href="index.php">Back to home</a></p>
</div>

<script>
const password = document.getElementById('password');

document.getElementById('show').addEventListener('change', function () {
    password.type = this.checked ? 'text' : 'password';
});

document.getElementById('loginForm').addEventListener('submit', function (event) {
    if (document.getElementById('username').value.trim() === '' || password.value === '') {
        event.preventDefault();
        document.getElementById('error').textContent = 'Please enter your username and password.';
    }
});
</script>
</body>
</html>