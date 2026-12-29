<?php
require_once __DIR__ . '/../includes/admin.php';

handle($conn, 'books.php', function (string $action, int $id) use ($conn): string {
    if ($action === 'delete') {
        run($conn, 'DELETE FROM books WHERE book_id = ?', [$id]);
        return 'Book deleted.';
    }
    $title = post('title'); $author = post('author'); $isbn = post('isbn') ?: null;
    $category = (int) post('category_id'); $year = post('published_year'); $qty = post('quantity');

    need($title !== '' && mb_strlen($title) <= 150, 'Title is required (max 150).');
    need($author !== '' && mb_strlen($author) <= 100, 'Author is required (max 100).');
    need(mb_strlen($isbn ?? '') <= 30, 'ISBN is too long.');
    need($category > 0, 'Select a category.');
    need(ctype_digit($year) && $year >= 1901 && $year <= date('Y'), 'Enter a year from 1901 to now.');
    need(ctype_digit($qty) && $qty <= 10000, 'Quantity must be 0-10000.');

    $data = [$title, $author, $isbn, $category, $year, $qty];
    if ($id === 0) {
        $data[] = $qty;
        run($conn, 'INSERT INTO books (title, author, isbn, category_id, published_year, quantity, available_quantity)
                    VALUES (?,?,?,?,?,?,?)', $data);
        return 'Book added.';
    }
    $conn->begin_transaction();
    $old = row($conn, 'SELECT quantity, available_quantity FROM books WHERE book_id = ? FOR UPDATE', [$id]);
    need($old !== null, 'Book not found.');
    $loaned = $old['quantity'] - $old['available_quantity'];
    need($qty >= $loaned, "Quantity cannot be less than the $loaned borrowed copies.");
    array_push($data, $qty - $loaned, $id);
    run($conn, 'UPDATE books SET title=?, author=?, isbn=?, category_id=?, published_year=?, quantity=?,
                available_quantity=? WHERE book_id=?', $data);
    $conn->commit();
    return 'Book updated.';
});

[$where, $params, $q] = search('b.book_id', 'b.title');
$list = rows($conn, "SELECT b.book_id AS id, b.title, b.author, b.isbn, b.category_id, b.published_year,
    b.quantity, b.available_quantity, c.category_name FROM books b
    JOIN categories c ON c.category_id = b.category_id $where ORDER BY b.book_id DESC", $params);
$categories = array_column(rows($conn, 'SELECT * FROM categories ORDER BY category_name'), 'category_name', 'category_id');

layout_start('Books', $q, 'Add Book');
?>
<div class="table-wrap"><table>
    <tr><th>ID</th><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Year</th><th>Available</th><th>Actions</th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <?php foreach (['id', 'title', 'author', 'isbn', 'category_name', 'published_year'] as $k): ?>
            <td><?= e((string) $r[$k]) ?></td>
        <?php endforeach; ?>
        <td><?= $r['available_quantity'] ?> / <?= $r['quantity'] ?></td>
        <td><?= modal_button($r) . post_button('delete', $r['id'], 'Delete') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="8">No records found.</td></tr><?php endif; ?>
</table></div>
<?php
modal_start('Book');
field('title', 'Title', 'text', 'required maxlength="150"');
field('author', 'Author', 'text', 'required maxlength="100"');
field('isbn', 'ISBN', 'text', 'maxlength="30"');
select_field('category_id', 'Category', $categories);
field('published_year', 'Published year', 'number', 'required min="1901" max="' . date('Y') . '"');
field('quantity', 'Quantity', 'number', 'required min="0" max="10000"');
modal_end();
layout_end();