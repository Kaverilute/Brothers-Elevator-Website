<?php
declare(strict_types=1);

$adminPageTitle = 'Industries Management';
$activeAdminNav = 'industries';
$requiredPermission = 'manage_industries';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    $delId = (int) ($_POST['id'] ?? 0);
    Database::execute('DELETE FROM industries WHERE id = ?', [$delId]);
    Helpers::setFlash('success', 'Industry removed.');
    Helpers::redirect(admin_url('industries/index.php'));
}

$industries = Database::fetchAll('SELECT * FROM industries ORDER BY display_order ASC, id ASC');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Manage industry sectors and suitable elevator recommendations.</p>
    <a href="<?= e(admin_url('industries/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-plus-lg me-1"></i>Add Industry</a>
</div>
<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Order</th><th>Industry</th><th>Suitable Elevators</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($industries as $ind): ?>
                <tr>
                    <td><?= (int) $ind['display_order'] ?></td>
                    <td><strong><?= e($ind['name']) ?></strong><div class="text-muted"><?= e($ind['short_description']) ?></div></td>
                    <td><?= e($ind['suitable_elevators']) ?></td>
                    <td><span class="badge <?= $ind['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($ind['status'])) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('industries/form.php?id=' . (int) $ind['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this industry?');">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $ind['id'] ?>">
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
