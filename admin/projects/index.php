<?php
declare(strict_types=1);

$adminPageTitle = 'Projects Management';
$activeAdminNav = 'projects';
$requiredPermission = 'manage_projects';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    $delId = (int) ($_POST['id'] ?? 0);
    Database::execute('DELETE FROM projects WHERE id = ?', [$delId]);
    Auth::logActivity(Auth::id(), 'project_deleted', 'project', $delId, 'Deleted project #' . $delId);
    Helpers::setFlash('success', 'Project deleted.');
    Helpers::redirect(admin_url('projects/index.php'));
}

$projects = Database::fetchAll('SELECT * FROM projects ORDER BY created_at DESC');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Manage verified installation projects. Keep demo placeholders unpublished.</p>
    <a href="<?= e(admin_url('projects/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-plus-lg me-1"></i>Add Project</a>
</div>
<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Project</th><th>Location</th><th>Category</th><th>Elevator Type</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($projects as $pr): ?>
                <tr>
                    <td>
                        <strong><?= e($pr['title']) ?></strong>
                        <?php if ((int) $pr['is_demo'] === 1): ?><span class="badge bg-warning text-dark ms-1">Demo</span><?php endif; ?>
                    </td>
                    <td><?= e($pr['location']) ?></td>
                    <td><?= e($pr['project_category']) ?></td>
                    <td><?= e($pr['elevator_type']) ?></td>
                    <td><span class="badge <?= $pr['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($pr['status'])) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('projects/form.php?id=' . (int) $pr['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this project?');">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $pr['id'] ?>">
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
