<?php
declare(strict_types=1);

$adminPageTitle = 'Admin Users & Roles';
$activeAdminNav = 'users';
$requiredPermission = 'manage_users';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? '';
    $uid = (int) ($_POST['id'] ?? 0);

    if ($uid === Auth::id()) {
        Helpers::setFlash('warning', 'You cannot disable or delete your own active account.');
    } elseif ($action === 'toggle_status' && $uid > 0) {
        $curr = Database::fetchColumn('SELECT status FROM admin_users WHERE id = ?', [$uid]);
        $next = $curr === 'active' ? 'disabled' : 'active';
        Database::execute('UPDATE admin_users SET status = ? WHERE id = ?', [$next, $uid]);
        Auth::logActivity(Auth::id(), 'admin_user_status', 'admin_user', $uid, "Changed user #{$uid} status to {$next}");
        Helpers::setFlash('success', "User status updated to {$next}.");
    }
    Helpers::redirect(admin_url('users/index.php'));
}

$users = Database::fetchAll(
    'SELECT u.*, r.name AS role_name
     FROM admin_users u
     INNER JOIN roles r ON r.id = u.role_id
     ORDER BY u.id ASC'
);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Manage role-based admin accounts (Super Admin, Admin, Content Manager, Enquiry Manager).</p>
    <a href="<?= e(admin_url('users/form.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-person-plus me-1"></i>Add Admin User</a>
</div>

<div class="be-admin-card card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Name</th><th>Username / Email</th><th>Role</th><th>Last Login</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?= e($u['full_name']) ?></strong></td>
                    <td><div><?= e($u['username']) ?></div><div class="text-muted"><?= e($u['email']) ?></div></td>
                    <td><span class="badge bg-light text-dark border"><?= e($u['role_name']) ?></span></td>
                    <td>
                        <div><?= e($u['last_login_at'] ? Helpers::formatDate($u['last_login_at'], 'd M Y H:i') : 'Never') ?></div>
                        <?php if ($u['last_login_ip']): ?><div class="text-muted"><?= e($u['last_login_ip']) ?></div><?php endif; ?>
                    </td>
                    <td><span class="badge <?= $u['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= e(admin_url('users/form.php?id=' . (int) $u['id'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <?php if ((int) $u['id'] !== Auth::id()): ?>
                                <form method="post">
                                    <?= Csrf::field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><?= $u['status'] === 'active' ? 'Disable' : 'Enable' ?></button>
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
