<?php
declare(strict_types=1);

$adminPageTitle = 'Pages & CMS Content';
$activeAdminNav = 'pages';
$requiredPermission = 'manage_pages';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    $delId = (int) ($_POST['id'] ?? 0);
    Database::execute('DELETE FROM pages WHERE id = ? AND page_type = "custom"', [$delId]);
    Helpers::setFlash('success', 'Custom page deleted.');
    Helpers::redirect(admin_url('pages/index.php'));
}

$pages = Database::fetchAll('SELECT * FROM pages ORDER BY page_type DESC, id ASC');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Edit Homepage sections, About Us mission/vision/values, Legal pages, or create custom CMS pages.</p>
    <a href="<?= e(admin_url('pages/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-plus-lg me-1"></i>New Custom Page</a>
</div>
<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Page</th><th>Type</th><th>Slug</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($pages as $pg): ?>
                <tr>
                    <td><strong><?= e($pg['title']) ?></strong></td>
                    <td><span class="badge bg-light text-dark border"><?= e(ucfirst($pg['page_type'])) ?></span></td>
                    <td>/<?= e($pg['slug']) ?></td>
                    <td><span class="badge <?= $pg['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($pg['status'])) ?></span></td>
                    <td><?= e(Helpers::formatDate($pg['updated_at'], 'd M Y')) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('pages/form.php?id=' . (int) $pg['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit Content</a>
                            <?php if ($pg['page_type'] === 'custom'): ?>
                                <form method="post" onsubmit="return confirm('Delete custom page?');">
                                    <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $pg['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
