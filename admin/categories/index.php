<?php
declare(strict_types=1);

$adminPageTitle = 'Product Categories';
$activeAdminNav = 'categories';
$requiredPermission = 'manage_categories';
require_once __DIR__ . '/../includes/header.php';

$editCat = null;
if (!empty($_GET['edit'])) {
    $editCat = Database::fetch('SELECT * FROM product_categories WHERE id = ? LIMIT 1', [(int) $_GET['edit']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $delId = (int) ($_POST['id'] ?? 0);
        Database::execute('DELETE FROM product_categories WHERE id = ?', [$delId]);
        Helpers::setFlash('success', 'Category deleted.');
        Helpers::redirect(admin_url('categories/index.php'));
    }

    $cid = (int) ($_POST['id'] ?? 0);
    $name = Validator::cleanString($_POST['name'] ?? '', 120);
    $slugIn = Validator::cleanString($_POST['slug'] ?? '', 140);
    $desc = Validator::cleanString($_POST['description'] ?? '', 1000);
    $order = (int) ($_POST['display_order'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name !== '') {
        $slug = Validator::ensureUniqueSlug('product_categories', $slugIn !== '' ? $slugIn : $name, $cid > 0 ? $cid : null);
        if ($cid > 0) {
            Database::execute('UPDATE product_categories SET name=?, slug=?, description=?, display_order=?, status=? WHERE id=?', [$name, $slug, $desc, $order, $status, $cid]);
            Helpers::setFlash('success', 'Category updated.');
        } else {
            Database::insert('INSERT INTO product_categories (name, slug, description, display_order, status) VALUES (?, ?, ?, ?, ?)', [$name, $slug, $desc, $order, $status]);
            Helpers::setFlash('success', 'Category added.');
        }
    }
    Helpers::redirect(admin_url('categories/index.php'));
}

$categories = Database::fetchAll('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS prod_count FROM product_categories c ORDER BY c.display_order ASC, c.id ASC');
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="be-admin-card card">
            <div class="card-header"><?= $editCat ? 'Edit Category' : 'Add Product Category' ?></div>
            <div class="card-body">
                <form method="post">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int) ($editCat['id'] ?? 0) ?>">
                    <div class="mb-3"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control" data-slug-source required value="<?= e($editCat['name'] ?? '') ?>"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Slug</label><input type="text" name="slug" class="form-control" data-slug-target value="<?= e($editCat['slug'] ?? '') ?>"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="2" class="form-control"><?= e($editCat['description'] ?? '') ?></textarea></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small fw-semibold">Order</label><input type="number" name="display_order" class="form-control" value="<?= (int) ($editCat['display_order'] ?? 0) ?>"></div>
                        <div class="col-6"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="active" <?= ($editCat['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= ($editCat['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="background:#142D46;"><?= $editCat ? 'Update Category' : 'Create Category' ?></button>
                    <?php if ($editCat): ?><a href="<?= e(admin_url('categories/index.php')) ?>" class="btn btn-outline-secondary">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="be-admin-card card">
            <div class="card-header">Existing Categories</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light"><tr><th>Order</th><th>Name</th><th>Products</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><?= (int) $c['display_order'] ?></td>
                            <td><strong><?= e($c['name']) ?></strong><div class="text-muted"><?= e($c['slug']) ?></div></td>
                            <td><?= (int) $c['prod_count'] ?></td>
                            <td><span class="badge <?= $c['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= e($c['status']) ?></span></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="?edit=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete category?');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
