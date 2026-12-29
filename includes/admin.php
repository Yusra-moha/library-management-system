<?php
require_once __DIR__ . '/../session_check.php';
require_role('admin');

function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Prepared statement helper
function run(mysqli $conn, string $sql, array $params = []): mysqli_stmt
{
    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt;
}

function rows(mysqli $conn, string $sql, array $params = []): array
{
    return run($conn, $sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function row(mysqli $conn, string $sql, array $params = []): ?array
{
    return run($conn, $sql, $params)->get_result()->fetch_assoc();
}

// PHP validation: stop with an error message
function need(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// Process a POST request, then redirect with a message
function handle(mysqli $conn, string $page, callable $work): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    verify_csrf();
    try {
        $_SESSION['flash'] = ['success', $work(post('action'), (int) post('id'))];
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $messages = [1062 => 'That value already exists.', 1451 => 'Cannot delete: other records use it.'];
        $_SESSION['flash'] = ['error', $messages[$e->getCode()] ?? 'Database error. Nothing was saved.'];
    } catch (RuntimeException $e) {
        $conn->rollback();
        $_SESSION['flash'] = ['error', $e->getMessage()];
    }
    redirect('admin/' . $page);
}

// Search by ID or name/title
function search(string $idColumn, string $nameColumn): array
{
    $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    return [
        "WHERE (? = '' OR $idColumn = ? OR $nameColumn LIKE ?)",
        [$q, ctype_digit($q) ? $q : '0', '%' . addcslashes($q, '%_\\') . '%'],
        $q
    ];
}

function layout_start(string $title, string $q, ?string $addLabel = null): void
{
    $name = 'Admin';
    $pic  = basename($_SESSION['profile_picture'] ?? '');
    $menu = ['Dashboard' => 'dashboard.php', 'Books' => 'books.php', 'Categories' => 'categories.php',
             'Members' => 'members.php', 'Borrowings' => 'borrowings.php', 'Users' => 'users.php',
             'Reports' => 'dashboard.php?report=summary'];
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Library Management</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body>
<header class="topbar">
    <div class="logo">LMS</div>
    <h1>Library Admin Panel</h1>
    <div class="session">Session expires in <span id="countdown">15:00</span> &middot;
        <strong><?= e($_SESSION['username']) ?></strong></div>
</header>
<div class="layout">
    <aside class="sidebar">
        <div class="welcome">
            <div class="avatar">
                <?php if ($pic !== '' && $pic !== 'default.png' && is_file(__DIR__ . '/../uploads/' . $pic)): ?>
                    <img src="<?= e(BASE_URL . 'uploads/' . $pic) ?>" alt="Profile" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                <?php else: ?>
                    <?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?>
                <?php endif; ?>
            </div>
            <div>Welcome!<strong><?= e($name) ?></strong></div>
        </div>
        <h2>General</h2>
        <nav class="nav">
            <?php foreach ($menu as $label => $link): ?>
                <a href="<?= e($link) ?>" class="<?= $label === $title ? 'active' : '' ?>"><?= $label ?></a>
            <?php endforeach; ?>
            <form method="post" action="<?= e(BASE_URL) ?>logout.php">
                <?= csrf_field() ?><button type="submit">Logout</button>
            </form>
        </nav>
    </aside>
    <main class="main">
        <div class="pagebar"><strong><?= e($title) ?></strong><span>Home / <?= e($title) ?></span></div>
        <div class="content">
            <?php if ($flash): ?><div class="alert alert-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></div><?php endif; ?>
            <form class="toolbar" method="get">
                <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Search by ID or name">
                <button class="btn btn-secondary">Search</button>
                <?php if ($addLabel): ?>
                    <button type="button" class="btn btn-primary" onclick="openModal({}, 'save')"><?= e($addLabel) ?></button>
                <?php endif; ?>
            </form>
    <?php
}

// Edit/Approve button that opens the modal prefilled
function modal_button(array $data, string $label = 'Edit', string $action = 'save'): string
{
    return '<button type="button" class="btn btn-secondary" onclick="openModal('
        . e(json_encode($data) . ", '$action'") . ')">' . $label . '</button> ';
}

// Delete/Reject/Return button with confirmation
function post_button(string $action, int $id, string $label, string $class = 'btn-danger'): string
{
    return '<form method="post" style="display:inline" onsubmit="return confirm(\'' . $label . ' this record?\')">'
        . csrf_field() . "<input type=\"hidden\" name=\"action\" value=\"$action\">"
        . "<input type=\"hidden\" name=\"id\" value=\"$id\"><button class=\"btn $class\">$label</button></form> ";
}

function field(string $name, string $label, string $type = 'text', string $attrs = 'required'): void
{
    echo "<label>$label<input type=\"$type\" name=\"$name\" $attrs></label>";
}

function select_field(string $name, string $label, array $options, string $attrs = 'required'): void
{
    echo "<label>$label<select name=\"$name\" $attrs><option value=\"\">Select</option>";
    foreach ($options as $value => $text) echo '<option value="' . e((string) $value) . '">' . e($text) . '</option>';
    echo '</select></label>';
}

function modal_start(string $title): void
{
    echo '<div class="modal" id="modal"><form method="post" class="modal-box" id="recordForm" novalidate>'
        . '<h3>' . $title . '</h3>' . csrf_field()
        . '<input type="hidden" name="action"><input type="hidden" name="id">';
}

function modal_end(): void
{
    echo '<button class="btn btn-primary">Save</button> '
        . '<button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button></form></div>';
}

function layout_end(): void
{
    ?>
        </div>
    </main>
</div>
<script>
const modal = document.getElementById('modal');
const form = document.getElementById('recordForm');

function openModal(data, action) {
    form.reset();
    for (const el of form.elements) {
        if (!el.name || el.name === 'csrf_token') continue;
        if (el.name === 'action') el.value = action;
        else if (el.name === 'id') el.value = data.id ?? 0;
        else if (el.name in data) el.value = data[el.name] ?? '';
    }
    modal.classList.add('open');
}
function closeModal() { modal.classList.remove('open'); }

// JavaScript validation
form.addEventListener('submit', event => {
    for (const el of form.elements) {
        if (el.willValidate) el.setCustomValidity(el.required && !el.value.trim() ? 'This field is required.' : '');
    }
    if (!form.reportValidity()) event.preventDefault();
});
form.addEventListener('input', event => event.target.setCustomValidity(''));

const endTime = Date.now() + <?= SESSION_TIMEOUT ?> * 1000;
const timer = setInterval(() => {
    const left = Math.max(0, Math.round((endTime - Date.now()) / 1000));
    document.getElementById('countdown').textContent =
        Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
    if (left === 0) {
        clearInterval(timer);
        setTimeout(() => location.href = '../login.php', 2000);
    }
}, 1000);
</script>
</body>
</html>
    <?php
}