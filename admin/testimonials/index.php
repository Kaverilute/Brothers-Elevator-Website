<?php
declare(strict_types=1);

$adminPageTitle = 'Testimonials Management';
$activeAdminNav = 'testimonials';
$requiredPermission = 'manage_testimonials';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    Database::execute('DELETE FROM testimonials WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    Helpers::setFlash('success', 'Testimonial deleted.');
    Helpers::redirect(admin_url('testimonials/index.php'));
}

$rows = Database::fetchAll('SELECT * FROM testimonials ORDER BY display_order ASC, id DESC');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Keep demo testimonials unpublished. Only publish genuine verified customer reviews.</p>
    <a href="<?= e(admin_url('testimonials/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-plus-lg me-1"></i>Add Testimonial</a>
</div>
<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Client</th><th>Location</th><th>Quote</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td>
                        <strong><?= e($r['client_name']) ?></strong>
                        <?php if ((int) $r['is_demo'] === 1): ?><span class="badge bg-warning text-dark ms-1">Demo</span><?php endif; ?>
                        <div class="text-muted"><?= e($r['company_name']) ?></div>
                    </td>
                    <td><?= e($r['location']) ?></td>
                    <td><?= e(mb_strimwidth($r['quote'], 0, 90, '...')) ?></td>
                    <td><span class="badge <?= $r['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('testimonials/form.php?id=' . (int) $r['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete testimonial?');">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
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
