<?php
require_once __DIR__ . '/../includes/admin.php';

handle($conn, 'users.php', function (string $action, int $id) use ($conn): string {
    $self = $id === (int) $_SESSION['user_id'];
    if ($action === 'delete') {
        need(!$self, 'You cannot delete your own account.');
        run($conn, 'DELETE FROM users WHERE user_id = ?', [$id]);
        return 'User deleted.';
    }
    $first = post('first_name'); $last = post('last_name'); $sex = post('sex');
    $username = post('username'); $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $phone = post('phone'); $email = post('email') ?: null; $type = post('user_type');
    $status = post('user_status'); $member = (int) post('member_id') ?: null;

    need($first !== '' && mb_strlen($first) <= 50 && $last !== '' && mb_strlen($last) <= 50, 'Enter first and last name.');
    need(in_array($sex, ['Male', 'Female'], true), 'Select sex.');
    need((bool) preg_match('/^[A-Za-z0-9_]{4,50}$/', $username), 'Username: 4-50 letters, numbers or _.');
    need($phone === '' || preg_match('/^\+?[0-9]{7,15}$/', $phone), 'Phone must be 7-15 digits.');
    need($email === null || (strlen($email) <= 100 && filter_var($email, FILTER_VALIDATE_EMAIL)), 'Invalid email.');
    need(in_array($type, ['admin', 'user'], true) && in_array($status, ['active', 'not active'], true), 'Select role and status.');
    need(!$self || ($type === 'admin' && $status === 'active'), 'You cannot demote or disable yourself.');
    need(($id > 0 && $password === '') || (strlen($password) >= 8 && strlen($password) <= 72), 'Password: 8-72 characters.');

    $data = [$first, $last, $sex, $username, $phone, $email, $type, $status, $member];
    if ($id === 0) {
        $data[] = password_hash($password, PASSWORD_DEFAULT);
        run($conn, 'INSERT INTO users (first_name, last_name, sex, username, phone, email, user_type,
                    user_status, member_id, password) VALUES (?,?,?,?,?,?,?,?,?,?)', $data);
        return 'User added.';
    }
    $conn->begin_transaction();
    run($conn, 'UPDATE users SET first_name=?, last_name=?, sex=?, username=?, phone=?, email=?,
                user_type=?, user_status=?, member_id=? WHERE user_id=?', array_merge($data, [$id]));
    if ($password !== '') {
        run($conn, 'UPDATE users SET password=? WHERE user_id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }
    $conn->commit();
    return 'User updated.';
});

[$where, $params, $q] = search('user_id', "CONCAT(first_name, ' ', last_name, ' ', username)");
$list = rows($conn, "SELECT user_id AS id, first_name, last_name, sex, username, phone, email,
    user_type, user_status, member_id FROM users $where ORDER BY user_id DESC", $params);
$members = array_column(rows($conn, "SELECT member_id, CONCAT(member_id, ' - ', full_name) AS name FROM members"), 'name', 'member_id');

layout_start('Users', $q, 'Add User');
?>
<div class="table-wrap"><table>
    <tr><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <td><?= $r['id'] ?></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
        <td><?= e($r['username']) ?></td><td><?= e($r['email']) ?></td>
        <td><?= e($r['user_type']) ?></td><td><?= e($r['user_status']) ?></td>
        <td><?= modal_button($r) . post_button('delete', $r['id'], 'Delete') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="7">No records found.</td></tr><?php endif; ?>
</table></div>
<?php
modal_start('User');
field('first_name', 'First name', 'text', 'required maxlength="50"');
field('last_name', 'Last name', 'text', 'required maxlength="50"');
select_field('sex', 'Sex', ['Male' => 'Male', 'Female' => 'Female']);
field('username', 'Username', 'text', 'required pattern="[A-Za-z0-9_]{4,50}"');
field('password', 'Password (leave blank to keep when editing)', 'password', 'minlength="8" maxlength="72"');
field('phone', 'Phone', 'tel', 'pattern="\+?[0-9]{7,15}"');
field('email', 'Email', 'email', 'maxlength="100"');
select_field('user_type', 'Role', ['user' => 'User', 'admin' => 'Admin']);
select_field('user_status', 'Status', ['active' => 'Active', 'not active' => 'Not active']);
select_field('member_id', 'Linked member', $members, '');
modal_end();
layout_end();