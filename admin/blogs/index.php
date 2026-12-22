<?php
declare(strict_types=1);

$adminPageTitle = 'Blog Management';
$activeAdminNav = 'blogs';
$requiredPermission = 'manage_blogs';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    $delId = (int) ($_POST['id'] ?? 0);
    Database::execute('DELETE FROM blogs WHERE id = ?', [$delId]);
    Helpers::setFlash('success', 'Article deleted.');
    Helpers::redirect(admin_url('blogs/index.php'));
}

$blogs = Database::fetchAll(
    'SELECT b.*, bc.name AS category_name
     FROM blogs b
     LEFT JOIN blog_categories bc ON bc.id = b.category_id
     ORDER BY b.created_at DESC'
);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Manage SEO articles, draft buyer guides, categories and tags.</p>
    <a href="<?= e(admin_url('blogs/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-plus-lg me-1"></i>New Article</a>
</div>

<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Title</th><th>Category</th><th>Author</th><th>Status</th><th>Featured</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($blogs as $b): ?>
                <tr>
                    <td><strong><?= e($b['title']) ?></strong><div class="text-muted">/blog/<?= e($b['slug']) ?></div></td>
                    <td><?= e($b['category_name'] ?: '—') ?></td>
                    <td><?= e($b['author_name']) ?></td>
                    <td><span class="badge <?= $b['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                    <td><?= (int) $b['is_featured'] === 1 ? '<span class="badge bg-warning text-dark">Yes</span>' : '—' ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('blogs/form.php?id=' . (int) $b['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this article?');">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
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
