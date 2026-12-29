<?php
require_once __DIR__ . '/../includes/admin.php';

handle($conn, 'borrowings.php', function (string $action, int $id) use ($conn): string {
    $admin = $_SESSION['user_id'];
    $conn->begin_transaction();
    $old = null;
    if ($id > 0) { // lock the row to prevent double approval or return
        $old = row($conn, 'SELECT * FROM borrowings WHERE borrowing_id = ? FOR UPDATE', [$id]);
        need($old !== null, 'Record not found.');
    }
    $status = $old['status'] ?? 'new';
    $active = in_array($status, ['borrowed', 'return_requested'], true);

    // Take one copy of a book, only if one is available
    $takeCopy = function (int $book, int $member) use ($conn): void {
        need(row($conn, "SELECT 1 FROM members WHERE member_id=? AND status='active'", [$member]) !== null, 'Member is not active.');
        $stmt = run($conn, 'UPDATE books SET available_quantity = available_quantity - 1
                            WHERE book_id=? AND available_quantity > 0', [$book]);
        need($stmt->affected_rows === 1, 'No copy is available.');
    };
    $borrow = post('borrow_date'); $due = post('due_date');
    $checkDates = function () use ($borrow, $due): void {
        need(valid_date($borrow) && valid_date($due) && $due >= $borrow, 'Set valid dates (due date not before borrow date).');
    };
    $book = (int) post('book_id'); $member = (int) post('member_id');

    if ($action === 'delete') {
        need($old && !$active, 'Confirm the return before deleting.');
        run($conn, 'DELETE FROM borrowings WHERE borrowing_id=?', [$id]);
        $message = 'Record deleted.';
    } elseif ($action === 'approve') {
        need($status === 'pending', 'This request was already processed.');
        $checkDates();
        $takeCopy((int) $old['book_id'], (int) $old['member_id']);
        run($conn, "UPDATE borrowings SET status='borrowed', borrow_date=?, due_date=?, user_id=? WHERE borrowing_id=?",
            [$borrow, $due, $admin, $id]);
        $message = 'Request approved.';
    } elseif ($action === 'reject') {
        need($status === 'pending', 'This request was already processed.');
        run($conn, "UPDATE borrowings SET status='rejected', user_id=? WHERE borrowing_id=?", [$admin, $id]);
        $message = 'Request rejected.';
    } elseif ($action === 'return') {
        need($active, 'This book is not currently borrowed.');
        run($conn, "UPDATE borrowings SET status='returned', return_date=CURDATE(), user_id=? WHERE borrowing_id=?", [$admin, $id]);
        run($conn, 'UPDATE books SET available_quantity = available_quantity + 1
                    WHERE book_id=? AND available_quantity < quantity', [$old['book_id']]);
        $message = 'Return confirmed.';
    } elseif ($status === 'new') {
        $checkDates();
        $takeCopy($book, $member);
        run($conn, "INSERT INTO borrowings (book_id, member_id, user_id, borrow_date, due_date, status)
                    VALUES (?,?,?,?,?,'borrowed')", [$book, $member, $admin, $borrow, $due]);
        $message = 'Borrowing added.';
    } elseif ($status === 'pending') {
        run($conn, 'UPDATE borrowings SET book_id=?, member_id=? WHERE borrowing_id=?', [$book, $member, $id]);
        $message = 'Request updated (use Approve to set dates).';
    } else {
        need($active, 'Closed records cannot be edited.');
        $checkDates();
        run($conn, 'UPDATE borrowings SET borrow_date=?, due_date=? WHERE borrowing_id=?', [$borrow, $due, $id]);
        $message = 'Dates updated (book and member stay the same).';
    }
    $conn->commit();
    return $message;
});

[$where, $params, $q] = search('br.borrowing_id', "CONCAT(b.title, ' ', m.full_name)");
$list = rows($conn, "SELECT br.borrowing_id AS id, br.book_id, br.member_id, b.title, m.full_name,
    br.borrow_date, br.due_date, br.return_date, br.status FROM borrowings br
    JOIN books b ON b.book_id = br.book_id JOIN members m ON m.member_id = br.member_id
    $where ORDER BY br.borrowing_id ASC", $params);
$books = array_column(rows($conn, 'SELECT book_id, title FROM books ORDER BY title'), 'title', 'book_id');
$members = array_column(rows($conn, 'SELECT member_id, full_name FROM members ORDER BY full_name'), 'full_name', 'member_id');
$defaults = ['borrow_date' => date('Y-m-d'), 'due_date' => date('Y-m-d', strtotime('+7 days'))];

layout_start('Borrowings', $q, 'Add Borrowing');
?>
<style>
.loans th, .loans td { padding: 12px 6px; font-size: 13px; white-space: nowrap; }
.loans th:first-child, .loans td:first-child { padding-left: 12px; }
.loans .borrow-actions { display: flex; flex-wrap: nowrap; gap: 4px; }
.loans .borrow-actions form { display: inline-flex; margin: 0; }
.loans .borrow-actions .btn { width: 72px; height: 36px; padding: 0; font-size: 13px; }
</style>
<div class="table-wrap"><table class="loans">
    <tr><th>ID</th><th>Book</th><th>Member</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($list as $r):
        $pending = $r['status'] === 'pending';
        $active  = in_array($r['status'], ['borrowed', 'return_requested'], true);
        // A button that explains why the action is not allowed
        $off = fn(string $label, string $class): string =>
            "<button type=\"button\" class=\"btn $class\" onclick=\"alert('" . [
                'Edit'    => 'This record is closed, so it cannot be edited.',
                'Approve' => 'Only pending requests can be approved.',
                'Reject'  => 'Only pending requests can be rejected.',
                'Delete'  => 'Return the book first, then delete.',
            ][$label] . "')\">$label</button>";
    ?>
    <tr>
        <?php foreach (['id', 'title', 'full_name', 'borrow_date', 'due_date', 'return_date', 'status'] as $k): ?>
            <td><?= e($k === 'status' ? str_replace('_', ' ', (string) $r[$k]) : (string) $r[$k]) ?></td>
        <?php endforeach; ?>
        <td>
            <div class="borrow-actions">
            <?php
            // 1. Edit
            echo ($pending || $active) ? modal_button($r) : $off('Edit', 'btn-secondary');

            // 2. Approve or Return
            if ($active) {
                echo post_button('return', $r['id'], 'Return', 'btn-success');
            } elseif ($pending) {
                echo str_replace('btn-secondary', 'btn-success',
                    modal_button(array_merge($r, $defaults), 'Approve', 'approve'));
            } else {
                echo $off('Approve', 'btn-success');
            }

            // 3. Reject
            echo $pending ? post_button('reject', $r['id'], 'Reject') : $off('Reject', 'btn-danger');

            // 4. Delete
            echo !$active ? post_button('delete', $r['id'], 'Delete') : $off('Delete', 'btn-danger');
            ?>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="8">No records found.</td></tr><?php endif; ?>
</table></div>
<?php
modal_start('Borrowing');
select_field('book_id', 'Book', $books);
select_field('member_id', 'Member', $members);
field('borrow_date', 'Borrow date', 'date', '');
field('due_date', 'Due date', 'date', '');
modal_end();
layout_end();