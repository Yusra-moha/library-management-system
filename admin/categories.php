<?php
require_once __DIR__ . '/../includes/admin.php';

handle($conn, 'categories.php', function (string $action, int $id) use ($conn): string {
    if ($action === 'delete') {
        run($conn, 'DELETE FROM categories WHERE category_id = ?', [$id]);
        return 'Category deleted.';
    }
    $name = post('category_name'); $description = post('description');
    need($name !== '' && mb_strlen($name) <= 100, 'Name is required (max 100).');
    need(mb_strlen($description) <= 1000, 'Description is too long.');

    if ($id === 0) {
        run($conn, 'INSERT INTO categories (category_name, description) VALUES (?,?)', [$name, $description]);
        return 'Category added.';
    }
    run($conn, 'UPDATE categories SET category_name=?, description=? WHERE category_id=?', [$name, $description, $id]);
    return 'Category updated.';
});

[$where, $params, $q] = search('category_id', 'category_name');
$list = rows($conn, "SELECT category_id AS id, category_name, description FROM categories $where ORDER BY category_id DESC", $params);

layout_start('Categories', $q, 'Add Category');
?>
<div class="table-wrap"><table>
    <tr><th>ID</th><th>Name</th><th>Description</th><th>Actions</th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
        <td><?= $r['id'] ?></td><td><?= e($r['category_name']) ?></td><td><?= e($r['description']) ?></td>
        <td><?= modal_button($r) . post_button('delete', $r['id'], 'Delete') ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="4">No records found.</td></tr><?php endif; ?>
</table></div>
<?php
modal_start('Category');
field('category_name', 'Name', 'text', 'required maxlength="100"');
field('description', 'Description', 'text', 'maxlength="1000"');
modal_end();
layout_end();