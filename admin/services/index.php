<?php
declare(strict_types=1);

$adminPageTitle = 'Services Management';
$activeAdminNav = 'services';
$requiredPermission = 'manage_services';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    Csrf::verifyOrFail();
    $delId = (int) ($_POST['id'] ?? 0);
    if ($delId > 0) {
        Database::execute('DELETE FROM services WHERE id = ?', [$delId]);
        Auth::logActivity(Auth::id(), 'service_deleted', 'service', $delId, 'Deleted service #' . $delId);
        Helpers::setFlash('success', 'Service deleted.');
    }
    Helpers::redirect(admin_url('services/index.php'));
}

$services = Database::fetchAll('SELECT * FROM services ORDER BY display_order ASC, id ASC');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Manage elevator installation, repair, AMC and custom services.</p>
    <a href="<?= e(admin_url('services/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;">
        <i class="bi bi-plus-lg me-1"></i>Add Service
    </a>
</div>
<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Order</th><th>Service</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td><?= (int) $s['display_order'] ?></td>
                    <td><strong><?= e($s['name']) ?></strong><div class="text-muted">/services/<?= e($s['slug']) ?></div></td>
                    <td><span class="badge <?= $s['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('services/form.php?id=' . (int) $s['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this service?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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
