<?php
/** Registration: creates a member and a linked user account. */
require_once __DIR__ . '/auth.php';

$isAdmin = is_logged_in() && $_SESSION['user_type'] === 'admin';

if (is_logged_in() && !$isAdmin) {
    redirect(dashboard_path());
}

$errors = [];
$data = ['first_name' => '', 'last_name' => '', 'sex' => '', 'username' => '', 'phone' => '', 'email' => ''];
$type   = 'user';
$status = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($data) as $field) {
        $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    // Anyone can choose, but a visitor's admin account needs approval
    $type   = ($_POST['user_type'] ?? '') === 'admin' ? 'admin' : 'user';
    $status = ($_POST['user_status'] ?? '') === 'not active' ? 'not active' : 'active';
    if (!$isAdmin && $type === 'admin') {
        $status = 'not active';
    }

    // Validate the text fields
    if (!preg_match("/^[\p{L}' -]{2,49}$/u", $data['first_name'])) $errors[] = 'First name: 2-49 letters.';
    if (!preg_match("/^[\p{L}' -]{2,49}$/u", $data['last_name']))  $errors[] = 'Last name: 2-49 letters.';
    if (!in_array($data['sex'], ['Male', 'Female'], true))         $errors[] = 'Select your sex.';
    if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $data['username']))  $errors[] = 'Username: 4-50 letters, numbers or _.';
    if (strlen($password) < 8 || strlen($password) > 72
        || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password: 8-72 characters with a letter and a number.';
    }
    if ($password !== $confirm)                                    $errors[] = 'Passwords do not match.';
    if (!preg_match('/^\+?[0-9]{7,15}$/', $data['phone']))         $errors[] = 'Phone: 7-15 digits.';
    if (strlen($data['email']) > 100 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email.';
    }

    // Username and email must be unique
    if (!$errors) {
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE username = ? OR email = ?');
        $stmt->bind_param('ss', $data['username'], $data['email']);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) $errors[] = 'Username or email is already used.';
    }

    // Validate the profile picture (optional)
    $picture = 'default.png';
    $extension = '';
    $file = $_FILES['profile_picture'] ?? null;

    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Picture upload failed or is larger than 2 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset($types[$mime]) || !getimagesize($file['tmp_name'])) {
                $errors[] = 'Picture must be JPG, PNG, GIF or WEBP.';
            } else {
                $extension = $types[$mime];
            }
        }
    }

    // Save the picture under a random name
    if (!$errors && $extension !== '') {
        $folder = __DIR__ . '/uploads';
        if (!is_dir($folder)) mkdir($folder, 0755);

        $picture = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], "$folder/$picture")) {
            $errors[] = 'Could not save the picture.';
        }
    }

    // Save member and user together (both or neither)
    if (!$errors) {
        try {
            $conn->begin_transaction();

            $fullName = $data['first_name'] . ' ' . $data['last_name'];
            $stmt = $conn->prepare(
                "INSERT INTO members (full_name, sex, phone, email, join_date, status)
                 VALUES (?, ?, ?, ?, CURDATE(), 'active')"
            );
            $stmt->bind_param('ssss', $fullName, $data['sex'], $data['phone'], $data['email']);
            $stmt->execute();
            $memberId = $conn->insert_id;

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO users (first_name, last_name, sex, username, password, phone, email,
                                    profile_picture, user_type, user_status, member_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('ssssssssssi', $data['first_name'], $data['last_name'], $data['sex'],
                $data['username'], $hash, $data['phone'], $data['email'], $picture,
                $type, $status, $memberId);
            $stmt->execute();

            $conn->commit();

            if ($isAdmin) {
                $_SESSION['flash'] = ['success', 'User added.'];
                redirect('admin/users.php');
            }
            redirect('login.php?registered=1');
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log($e->getMessage());
            if ($picture !== 'default.png') unlink(__DIR__ . '/uploads/' . $picture);
            $errors[] = 'Registration failed. The username or email may already be used.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Library</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="register">
<div class="box">
    <h2>Create Account</h2>

    <div class="error" id="errors">
        <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
    </div>

    <form method="post" action="register.php" enctype="multipart/form-data" id="registerForm" novalidate>
        <?= csrf_field() ?>

        <label>User ID <input type="text" value="Auto" readonly></label>
        <label>First name <input type="text" name="first_name" maxlength="49" value="<?= e($data['first_name']) ?>"></label>
        <label>Last name <input type="text" name="last_name" maxlength="49" value="<?= e($data['last_name']) ?>"></label>
        <label>Sex
            <select name="sex">
                <option value="">Select</option>
                <option value="Male" <?= $data['sex'] === 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= $data['sex'] === 'Female' ? 'selected' : '' ?>>Female</option>
            </select>
        </label>
        <label>Username <input type="text" name="username" maxlength="50" value="<?= e($data['username']) ?>"></label>
        <label>Password <input type="password" name="password" maxlength="72" autocomplete="new-password"></label>
        <label>Confirm password <input type="password" name="confirm_password" maxlength="72" autocomplete="new-password"></label>
        <label>Phone <input type="tel" name="phone" maxlength="16" value="<?= e($data['phone']) ?>"></label>
        <label>Email <input type="email" name="email" maxlength="100" value="<?= e($data['email']) ?>"></label>
        <label>Profile picture (optional, max 2 MB)
            <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/gif,image/webp">
        </label>
        <label>User type
            <select name="user_type">
                <option value="user" <?= $type === 'user' ? 'selected' : '' ?>>user</option>
                <option value="admin" <?= $type === 'admin' ? 'selected' : '' ?>>admin</option>
            </select>
        </label>
        <label>User status
            <select name="user_status">
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>active</option>
                <option value="not active" <?= $status === 'not active' ? 'selected' : '' ?>>not active</option>
            </select>
        </label>

        <button type="submit">Submit</button>
        <button type="reset">Reset</button>
    </form>

    <?php if ($isAdmin): ?>
        <p><a href="admin/users.php">Back to Users</a></p>
    <?php else: ?>
        <p>Already registered? <a href="login.php">Login</a></p>
    <?php endif; ?>
</div>

<script>
const form = document.getElementById('registerForm');
const box = document.getElementById('errors');

form.addEventListener('submit', function (event) {
    const value = name => form.elements[name].value.trim();
    const password = form.elements['password'].value;
    const file = form.elements['profile_picture'].files[0];
    const namePattern = /^[\p{L}' -]{2,49}$/u;
    const errors = [];

    if (!namePattern.test(value('first_name'))) errors.push('First name: 2-49 letters.');
    if (!namePattern.test(value('last_name'))) errors.push('Last name: 2-49 letters.');
    if (value('sex') === '') errors.push('Select your sex.');
    if (!/^[A-Za-z0-9_]{4,50}$/.test(value('username'))) errors.push('Username: 4-50 letters, numbers or _.');
    if (password.length < 8 || !/[A-Za-z]/.test(password) || !/[0-9]/.test(password)) {
        errors.push('Password: at least 8 characters with a letter and a number.');
    }
    if (password !== form.elements['confirm_password'].value) errors.push('Passwords do not match.');
    if (!/^\+?[0-9]{7,15}$/.test(value('phone'))) errors.push('Phone: 7-15 digits.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value('email'))) errors.push('Enter a valid email.');
    if (file && (file.size > 2 * 1024 * 1024 || !/^image\/(jpeg|png|gif|webp)$/.test(file.type))) {
        errors.push('Picture must be JPG, PNG, GIF or WEBP, max 2 MB.');
    }

    if (errors.length > 0) {
        event.preventDefault();
        box.textContent = errors.join(' ');
        window.scrollTo(0, 0);
    }
});

form.addEventListener('reset', () => box.textContent = '');
</script>
</body>
</html>