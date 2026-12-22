<?php
declare(strict_types=1);

$adminPageTitle = 'Products Management';
$activeAdminNav = 'products';
$requiredPermission = 'manage_products';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    $delId = (int) ($_POST['id'] ?? 0);
    if ($delId > 0) {
        Database::execute('DELETE FROM products WHERE id = ?', [$delId]);
        Auth::logActivity(Auth::id(), 'product_deleted', 'product', $delId, 'Deleted product #' . $delId);
        Helpers::setFlash('success', 'Product deleted.');
    }
    Helpers::redirect(admin_url('products/index.php'));
}

$products = Database::fetchAll(
    'SELECT p.*, pc.name AS category_name
     FROM products p
     LEFT JOIN product_categories pc ON pc.id = p.category_id
     ORDER BY p.display_order ASC, p.id ASC'
);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Manage elevator products, technical specifications, galleries and SEO fields.</p>
    <a href="<?= e(admin_url('products/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;">
        <i class="bi bi-plus-lg me-1"></i>Add Product
    </a>
</div>

<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Order</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Featured</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= (int) $p['display_order'] ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= e(asset($p['main_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>" alt="" style="width:48px;height:36px;object-fit:cover;" class="rounded border">
                            <div>
                                <div class="fw-semibold"><?= e($p['name']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;">/products/<?= e($p['slug']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= e($p['category_name'] ?: 'Uncategorized') ?></td>
                    <td><?= (int) $p['is_featured'] === 1 ? '<span class="badge bg-warning text-dark">Featured</span>' : '—' ?></td>
                    <td>
                        <span class="badge <?= $p['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>">
                            <?= e(ucfirst($p['status'])) ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('products/form.php?id=' . (int) $p['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this product?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
