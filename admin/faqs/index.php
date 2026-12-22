<?php
declare(strict_types=1);

$adminPageTitle = 'FAQs Management';
$activeAdminNav = 'faqs';
$requiredPermission = 'manage_faqs';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    Database::execute('DELETE FROM faqs WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    Helpers::setFlash('success', 'FAQ deleted.');
    Helpers::redirect(admin_url('faqs/index.php'));
}

$faqs = Database::fetchAll('SELECT * FROM faqs ORDER BY display_order ASC, id ASC');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Manage Frequently Asked Questions displayed on the homepage.</p>
    <a href="<?= e(admin_url('faqs/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-plus-lg me-1"></i>Add FAQ</a>
</div>
<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Order</th><th>Question</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($faqs as $f): ?>
                <tr>
                    <td><?= (int) $f['display_order'] ?></td>
                    <td><strong><?= e($f['question']) ?></strong><div class="text-muted"><?= e(mb_strimwidth($f['answer'], 0, 100, '...')) ?></div></td>
                    <td><?= e($f['category']) ?></td>
                    <td><span class="badge <?= $f['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($f['status'])) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('faqs/form.php?id=' . (int) $f['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this FAQ?');">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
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
