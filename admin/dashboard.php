<?php
/** Admin dashboard: statistics, quick actions and reports. */
require_once __DIR__ . '/../session_check.php';
require_role('admin');

// Run a fixed query (no user input) and return one number
function count_value(mysqli $conn, string $sql): int
{
    return (int) $conn->query($sql)->fetch_row()[0];
}

$stats = [
    'Members'        => count_value($conn, 'SELECT COUNT(*) FROM members'),
    'Borrowed Books' => count_value($conn, "SELECT COUNT(*) FROM borrowings WHERE status IN ('borrowed','return_requested')"),
    'Books'          => count_value($conn, 'SELECT COUNT(*) FROM books'),
    'Users'          => count_value($conn, 'SELECT COUNT(*) FROM users'),
];

// Reports: only these keys are allowed
$reports = [
    'summary' => ['Borrowing Summary',
        'SELECT status AS `Status`, COUNT(*) AS `Total` FROM borrowings GROUP BY status'],
    'borrowed' => ['Borrowed Books',
        "SELECT br.borrowing_id AS `ID`, b.title AS `Book`, m.full_name AS `Member`,
                br.borrow_date AS `Borrowed`, br.due_date AS `Due`
         FROM borrowings br
         JOIN books b ON b.book_id = br.book_id
         JOIN members m ON m.member_id = br.member_id
         WHERE br.status IN ('borrowed','return_requested')
         ORDER BY br.due_date"],
    'overdue' => ['Overdue Books',
        "SELECT br.borrowing_id AS `ID`, b.title AS `Book`, m.full_name AS `Member`,
                m.phone AS `Phone`, br.due_date AS `Due`
         FROM borrowings br
         JOIN books b ON b.book_id = br.book_id
         JOIN members m ON m.member_id = br.member_id
         WHERE br.status IN ('borrowed','return_requested') AND br.due_date < CURDATE()
         ORDER BY br.due_date"],
    'popular' => ['Most Borrowed Books',
        "SELECT b.book_id AS `ID`, b.title AS `Book`, COUNT(*) AS `Times Borrowed`
         FROM borrowings br
         JOIN books b ON b.book_id = br.book_id
         WHERE br.status IN ('borrowed','return_requested','returned')
         GROUP BY b.book_id, b.title
         ORDER BY COUNT(*) DESC
         LIMIT 10"],
];

$report = $_GET['report'] ?? '';
$report = is_string($report) && isset($reports[$report]) ? $report : '';
$rows   = $report ? $conn->query($reports[$report][1])->fetch_all(MYSQLI_ASSOC) : [];

$page      = $report ? 'Reports' : 'Dashboard';
$firstName = strtok($_SESSION['full_name'], ' ');
$initial   = mb_strtoupper(mb_substr($firstName, 0, 1));

$menu = [
    'Dashboard'  => 'dashboard.php',
    'Books'      => 'books.php',
    'Categories' => 'categories.php',
    'Members'    => 'members.php',
    'Borrowings' => 'borrowings.php',
    'Users'      => 'users.php',
    'Reports'    => 'dashboard.php?report=summary',
];

$actions = [
    'Manage Books'   => 'books.php',
    'Manage Members' => 'members.php',
    'Borrowings'     => 'borrowings.php',
    'Reports'        => 'dashboard.php?report=summary',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page) ?> - Library Management</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/style.css">
</head>
<body>

<header class="topbar">
    <div class="logo">LMS</div>
    <h1>Library Admin Panel</h1>
    <div class="session">
        Session expires in <span id="countdown">15:00</span> &middot;
        <strong><?= e($_SESSION['username']) ?></strong>
    </div>
</header>

<div class="layout">
    <aside class="sidebar">
        <div class="welcome">
            <div class="avatar"><?= e($initial) ?></div>
            <div>Welcome!<strong>Admin</strong></div>
        </div>
        <h2>General</h2>
        <nav class="nav">
            <?php foreach ($menu as $label => $link): ?>
                <a href="<?= e($link) ?>" class="<?= $label === $page ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <form method="post" action="<?= e(BASE_URL) ?>logout.php">
                <?= csrf_field() ?>
                <button type="submit">Logout</button>
            </form>
        </nav>
    </aside>

    <main class="main">
        <div class="pagebar">
            <strong><?= e($page) ?></strong>
            <span><a href="<?= e(BASE_URL) ?>index.php">Home</a> / <?= e($page) ?></span>
        </div>

        <div class="content">
        <?php if ($report === ''): ?>
            <div class="grid">
                <?php $color = 1; foreach ($stats as $label => $total): ?>
                    <div class="stat stat-<?= $color++ ?>">
                        <strong><?= $total ?></strong>
                        <span><?= e($label) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="grid">
                <?php foreach ($actions as $label => $link): ?>
                    <a class="action" href="<?= e($link) ?>">
                        <span><?= e($label) ?></span>
                        <b>&rarr;</b>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="toolbar">
                <?php foreach ($reports as $key => $item): ?>
                    <a class="btn <?= $key === $report ? 'btn-primary' : 'btn-secondary' ?>"
                       href="dashboard.php?report=<?= e($key) ?>"><?= e($item[0]) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="table-wrap">
                <table>
                    <?php if ($rows): ?>
                        <tr>
                            <?php foreach (array_keys($rows[0]) as $heading): ?>
                                <th><?= e($heading) ?></th>
                            <?php endforeach; ?>
                        </tr>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($row as $value): ?>
                                    <td><?= e((string) $value) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td>No records found.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        <?php endif; ?>
        </div>
    </main>
</div>

<script>
// Countdown: opens the login page when the session expires
const endTime = Date.now() + <?= SESSION_TIMEOUT ?> * 1000;

function updateCountdown() {
    const left = Math.max(0, Math.round((endTime - Date.now()) / 1000));
    document.getElementById('countdown').textContent =
        Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');

    if (left === 0) {
        clearInterval(timer);
        setTimeout(() => window.location.href = '../login.php', 2000);
    }
}

const timer = setInterval(updateCountdown, 1000);
updateCountdown();
</script>
</body>
</html>