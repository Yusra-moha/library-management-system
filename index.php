<?php
/** Public home page: statistics, categories, books and search. */
require_once __DIR__ . '/auth.php';

// Read the search text and selected category
$q = $_GET['q'] ?? '';
$q = is_string($q) ? substr(trim($q), 0, 100) : '';
$categoryId = (int) ($_GET['category'] ?? 0);

// Statistics
$stats = $conn->query(
    'SELECT (SELECT COUNT(*) FROM books) AS titles,
            (SELECT COALESCE(SUM(available_quantity), 0) FROM books) AS available,
            (SELECT COUNT(*) FROM categories) AS categories,
            (SELECT COUNT(*) FROM members) AS members'
)->fetch_assoc();

// Categories for the sidebar
$categories = $conn->query(
    'SELECT c.category_id, c.category_name, COUNT(b.book_id) AS total
     FROM categories c
     LEFT JOIN books b ON b.category_id = c.category_id
     GROUP BY c.category_id, c.category_name
     ORDER BY c.category_name'
)->fetch_all(MYSQLI_ASSOC);

// Books: search by ID, title or author
$bookId = ctype_digit($q) ? (int) $q : 0;
$like   = '%' . addcslashes($q, '%_\\') . '%';

$stmt = $conn->prepare(
    "SELECT b.book_id, b.title, b.author, b.published_year,
            b.available_quantity, c.category_name
     FROM books b
     JOIN categories c ON c.category_id = b.category_id
     WHERE (? = 0 OR b.category_id = ?)
       AND (? = '' OR b.book_id = ? OR b.title LIKE ? OR b.author LIKE ?)
     ORDER BY b.book_id DESC"
);
$stmt->bind_param('iisiss', $categoryId, $categoryId, $q, $bookId, $like, $like);
$stmt->execute();
$books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Library Management System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="home">
<header>
    <h1>Library Management System</h1>
    <p>Find books and manage your borrowing</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <?php if (is_logged_in()): ?>
        <a href="<?= e(BASE_URL . dashboard_path()) ?>">Dashboard</a>
        <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <button type="submit">Logout</button>
        </form>
    <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    <?php endif; ?>
</nav>

<div class="layout">
    <aside>
        <h3>Categories</h3>
        <a href="index.php">All books</a>
        <?php foreach ($categories as $category): ?>
            <a href="index.php?category=<?= (int) $category['category_id'] ?>">
                <?= e($category['category_name']) ?> (<?= (int) $category['total'] ?>)
            </a>
        <?php endforeach; ?>
    </aside>

    <main>
        <div class="stats">
            <div class="card"><strong><?= (int) $stats['titles'] ?></strong>Book titles</div>
            <div class="card"><strong><?= (int) $stats['available'] ?></strong>Available copies</div>
            <div class="card"><strong><?= (int) $stats['categories'] ?></strong>Categories</div>
            <div class="card"><strong><?= (int) $stats['members'] ?></strong>Members</div>
        </div>

        <form class="search" method="get" action="index.php" id="searchForm">
            <input type="hidden" name="category" value="<?= $categoryId ?>">
            <input type="text" name="q" id="q" maxlength="100" value="<?= e($q) ?>" placeholder="Search by ID, title or author">
            <button type="submit">Search</button>
        </form>

        <div class="table">
            <table>
                <tr><th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Year</th><th>Available</th></tr>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td><?= (int) $book['book_id'] ?></td>
                        <td><?= e($book['title']) ?></td>
                        <td><?= e($book['author']) ?></td>
                        <td><?= e($book['category_name']) ?></td>
                        <td><?= e((string) $book['published_year']) ?></td>
                        <td><?= (int) $book['available_quantity'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$books): ?>
                    <tr><td colspan="6">No books found.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </main>
</div>

<footer>&copy; <?= date('Y') ?> Library Management System</footer>

<script>
document.getElementById('searchForm').addEventListener('submit', function (event) {
    if (document.getElementById('q').value.length > 100) {
        event.preventDefault();
        alert('Search text is too long.');
    }
});
</script>
</body>
</html>