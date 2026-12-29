<?php
/** User dashboard: browse, borrow, history and profile (tabs). */
require_once __DIR__ . '/../session_check.php';
require_role('user');

$userId   = (int) $_SESSION['user_id'];
$memberId = $_SESSION['member_id']; // always from the session, never from the form

function post_text(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function query(mysqli $conn, string $sql, array $params = []): mysqli_stmt
{
    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt;
}

function check(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

$tab = $_GET['tab'] ?? 'books';
$tab = in_array($tab, ['books', 'history', 'profile'], true) ? $tab : 'books';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_text('action');
    $id = (int) post_text('id');

    try {
        $conn->begin_transaction();

        if ($action === 'borrow') {
            // Locking the member row stops duplicate requests
            $member = query($conn, 'SELECT status FROM members WHERE member_id = ? FOR UPDATE', [$memberId])
                ->get_result()->fetch_assoc();
            check($member && $member['status'] === 'active', 'You need an active membership to borrow.');

            $book = query($conn, 'SELECT available_quantity FROM books WHERE book_id = ?', [$id])
                ->get_result()->fetch_assoc();
            check($book && $book['available_quantity'] > 0, 'This book is not available.');

            $open = query($conn, "SELECT borrowing_id FROM borrowings WHERE member_id = ? AND book_id = ?
                AND status IN ('pending','borrowed','return_requested')", [$memberId, $id])->get_result();
            check($open->num_rows === 0, 'You already requested or borrowed this book.');

            query($conn, "INSERT INTO borrowings (book_id, member_id, status) VALUES (?, ?, 'pending')", [$id, $memberId]);
            $message = 'Borrow request sent.';
        } elseif ($action === 'return') {
            $stmt = query($conn, "UPDATE borrowings SET status = 'return_requested', return_request_date = NOW()
                WHERE borrowing_id = ? AND member_id = ? AND status = 'borrowed'", [$id, $memberId]);
            check($stmt->affected_rows === 1, 'This return cannot be requested.');
            $message = 'Return request sent.';
        } elseif ($action === 'profile') {
            $first = post_text('first_name');
            $last  = post_text('last_name');
            $phone = post_text('phone');
            $email = post_text('email');
            $new   = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
            $old   = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';

            check((bool) preg_match("/^[\p{L}' -]{2,49}$/u", $first), 'First name: 2-49 letters.');
            check((bool) preg_match("/^[\p{L}' -]{2,49}$/u", $last), 'Last name: 2-49 letters.');
            check((bool) preg_match('/^\+?[0-9]{7,15}$/', $phone), 'Phone: 7-15 digits.');
            check(strlen($email) <= 100 && filter_var($email, FILTER_VALIDATE_EMAIL), 'Enter a valid email.');

            query($conn, 'UPDATE users SET first_name = ?, last_name = ?, phone = ?, email = ? WHERE user_id = ?',
                [$first, $last, $phone, $email, $userId]);
            query($conn, 'UPDATE members SET full_name = ?, phone = ?, email = ? WHERE member_id = ?',
                ["$first $last", $phone, $email, $memberId]);

            if ($new !== '') {
                $user = find_user_by_id($conn, $userId);
                check(password_verify($old, $user['password']), 'Current password is wrong.');
                check(strlen($new) >= 8 && strlen($new) <= 72 && preg_match('/[A-Za-z]/', $new)
                    && preg_match('/[0-9]/', $new), 'New password: 8-72 characters with a letter and number.');
                query($conn, 'UPDATE users SET password = ? WHERE user_id = ?',
                    [password_hash($new, PASSWORD_DEFAULT), $userId]);
            }
            $message = 'Profile updated.';
        } else {
            check(false, 'Unknown action.');
        }

        $conn->commit();
        $_SESSION['flash'] = ['success', $message];
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $_SESSION['flash'] = ['error', $e->getCode() === 1062 ? 'That email is already used.' : 'Database error.'];
    } catch (RuntimeException $e) {
        $conn->rollback();
        $_SESSION['flash'] = ['error', $e->getMessage()];
    }
    redirect('user/dashboard.php?tab=' . $tab);
}

$user = find_user_by_id($conn, $userId);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$books = query($conn, "SELECT b.book_id, b.title, b.author, c.category_name, b.available_quantity
    FROM books b JOIN categories c ON c.category_id = b.category_id
    WHERE ? = '' OR b.book_id = ? OR b.title LIKE ? ORDER BY b.title",
    [$q, ctype_digit($q) ? $q : '0', '%' . addcslashes($q, '%_\\') . '%'])->get_result()->fetch_all(MYSQLI_ASSOC);

$history = query($conn, 'SELECT br.borrowing_id, b.title, br.request_date, br.borrow_date,
    br.due_date, br.return_date, br.status FROM borrowings br JOIN books b ON b.book_id = br.book_id
    WHERE br.member_id = ? ORDER BY br.borrowing_id DESC', [$memberId])->get_result()->fetch_all(MYSQLI_ASSOC);

$tabs = ['books' => 'Browse Books', 'history' => 'My Borrowings', 'profile' => 'My Profile'];
$pic  = basename($_SESSION['profile_picture'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tabs[$tab]) ?> - Library</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="logo">LMS</div>
    <h1>Library User Panel</h1>
    <div class="session">Session expires in
        <span id="countdown" data-seconds="<?= SESSION_TIMEOUT ?>">15:00</span> &middot;
        <strong><?= e($user['username']) ?></strong></div>
</header>

<div class="layout">
    <aside class="sidebar">
        <div class="welcome">
            <div class="avatar">
                <?php if ($pic !== '' && $pic !== 'default.png' && is_file(__DIR__ . '/../uploads/' . $pic)): ?>
                    <img src="<?= e(BASE_URL . 'uploads/' . $pic) ?>" alt="Profile" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                <?php else: ?>
                    <?= e(mb_strtoupper(mb_substr($user['first_name'], 0, 1))) ?>
                <?php endif; ?>
            </div>
            <div>Welcome!<strong><?= e($user['first_name']) ?></strong></div>
        </div>
        <h2>General</h2>
        <nav class="nav">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="dashboard.php?tab=<?= $key ?>" class="<?= $key === $tab ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>
            <form method="post" action="<?= e(BASE_URL) ?>logout.php">
                <?= csrf_field() ?><button type="submit">Logout</button>
            </form>
        </nav>
    </aside>

    <main class="main">
        <div class="pagebar"><strong><?= e($tabs[$tab]) ?></strong></div>
        <div class="content">
        <?php if ($flash): ?><div class="alert alert-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></div><?php endif; ?>

        <?php if ($tab === 'books'): ?>
            <form class="toolbar" method="get">
                <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Search by ID or title">
                <button class="btn btn-primary">Search</button>
            </form>
            <div class="table-wrap"><table>
                <tr><th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Available</th><th>Action</th></tr>
                <?php foreach ($books as $b): ?>
                <tr>
                    <td><?= $b['book_id'] ?></td><td><?= e($b['title']) ?></td><td><?= e($b['author']) ?></td>
                    <td><?= e($b['category_name']) ?></td><td><?= $b['available_quantity'] ?></td>
                    <td>
                    <?php if ($b['available_quantity'] > 0): ?>
                        <form method="post" data-confirm="Request this book?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="borrow">
                            <input type="hidden" name="id" value="<?= $b['book_id'] ?>">
                            <button class="btn btn-success">Borrow</button>
                        </form>
                    <?php else: ?>Not available<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$books): ?><tr><td colspan="6">No books found.</td></tr><?php endif; ?>
            </table></div>

        <?php elseif ($tab === 'history'): ?>
            <div class="table-wrap"><table>
                <tr><th>Book</th><th>Requested</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th>Action</th></tr>
                <?php foreach ($history as $h): ?>
                <tr>
                    <?php foreach (['title', 'request_date', 'borrow_date', 'due_date', 'return_date', 'status'] as $k): ?>
                        <td><?= e((string) $h[$k]) ?></td>
                    <?php endforeach; ?>
                    <td>
                    <?php if ($h['status'] === 'borrowed'): ?>
                        <form method="post" data-confirm="Request to return this book?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="return">
                            <input type="hidden" name="id" value="<?= $h['borrowing_id'] ?>">
                            <button class="btn btn-primary">Return</button>
                        </form>
                    <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$history): ?><tr><td colspan="7">No borrowing history.</td></tr><?php endif; ?>
            </table></div>

        <?php else: ?>
            <p><strong>Name:</strong> <?= e($user['first_name'] . ' ' . $user['last_name']) ?></p>
            <p><strong>Email:</strong> <?= e($user['email']) ?></p>
            <p><strong>Phone:</strong> <?= e($user['phone']) ?></p><br>
            <button type="button" class="btn btn-primary" data-open="profileModal">Edit Profile</button>

            <div class="modal" id="profileModal">
                <form method="post" action="dashboard.php?tab=profile" class="modal-box" data-validate novalidate>
                    <h3>Edit Profile</h3>
                    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                    <label>First name<input name="first_name" value="<?= e($user['first_name']) ?>" maxlength="49" required></label>
                    <label>Last name<input name="last_name" value="<?= e($user['last_name']) ?>" maxlength="49" required></label>
                    <label>Phone<input type="tel" name="phone" value="<?= e($user['phone']) ?>" pattern="\+?[0-9]{7,15}" required></label>
                    <label>Email<input type="email" name="email" value="<?= e($user['email']) ?>" maxlength="100" required></label>
                    <label>Current password<input type="password" name="current_password" maxlength="72"></label>
                    <label>New password (optional)<input type="password" name="new_password" minlength="8" maxlength="72"></label>
                    <p><button type="button" class="btn btn-secondary" data-toggle-password>Show / hide passwords</button></p><br>
                    <button class="btn btn-primary">Save</button>
                    <button type="button" class="btn btn-secondary" data-close>Cancel</button>
                </form>
            </div>
        <?php endif; ?>
        </div>
    </main>
</div>
<script src="<?= e(BASE_URL) ?>scripts/main.js"></script>
</body>
</html>