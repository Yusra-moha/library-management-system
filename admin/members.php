<?php
require_once __DIR__ . '/../includes/admin.php';

handle($conn, 'members.php', function (string $action, int $id) use ($conn): string {
    if ($action === 'delete') {
        run($conn, 'DELETE FROM members WHERE member_id = ?', [$id]);
        return 'Member deleted.';
    }
    $name = post('full_name'); $sex = post('sex'); $phone = post('phone'); $email = post('email');
    $address = post('address'); $joined = post('join_date'); $status = post('status');

    need($name !== '' && mb_strlen($name) <= 100, 'Full name is required.');
    need(in_array($sex, ['Male', 'Female'], true), 'Select sex.');
    need((bool) preg_match('/^\+?[0-9]{7,15}$/', $phone), 'Phone must be 7-15 digits.');
    need($email === '' || (strlen($email) <= 100 && filter_var($email, FILTER_VALIDATE_EMAIL)), 'Invalid email.');
    need(mb_strlen($address) <= 255, 'Address is too long.');
    need(valid_date($joined), 'Invalid join date.');
    need(in_array($status, ['active', 'not active'], true), 'Select status.');

    $data = [$name, $sex, $phone, $email, $address, $joined, $status];
    if ($id === 0) {
        run($conn, 'INSERT INTO members (full_name, sex, phone, email, address, join_date, status)
                    VALUES (?,?,?,?,?,?,?)', $data);
        return 'Member added.';
    }
    $data[] = $id;
    run($conn, 'UPDATE members SET full_name=?, sex=?, phone=?, email=?, address=?, join_date=?, status=?
                WHERE member_id=?', $data);
    return 'Member updated.';
});

[$where, $params, $q] = search('member_id', 'full_name');
$list = rows($conn, "SELECT member_id AS id, full_name, sex, phone, email, address, join_date, status
    FROM members $where ORDER BY member_id DESC", $params);

layout_start('Members', $q, 'Add Member');
?>
<div class="table-wrap"><table>
    <tr><th>ID</th><th>Name</th><th>Sex</th><th>Phone</th><th>Email</th><th>Address</th><th>Joined</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <?php foreach ($r as $value): ?><td><?= e((string) $value) ?></td><?php endforeach; ?>
        <td><?= modal_button($r) . post_button('delete', $r['id'], 'Delete') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="9">No records found.</td></tr><?php endif; ?>
</table></div>
<?php
modal_start('Member');
field('full_name', 'Full name', 'text', 'required maxlength="100"');
select_field('sex', 'Sex', ['Male' => 'Male', 'Female' => 'Female']);
field('phone', 'Phone', 'tel', 'required pattern="\+?[0-9]{7,15}"');
field('email', 'Email', 'email', 'maxlength="100"');
field('address', 'Address', 'text', 'maxlength="255"');
field('join_date', 'Join date', 'date');
select_field('status', 'Status', ['active' => 'Active', 'not active' => 'Not active']);
modal_end();
layout_end();