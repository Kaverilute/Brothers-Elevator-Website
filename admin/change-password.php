<?php
declare(strict_types=1);

$adminPageTitle = 'Change Password';
$activeAdminNav = 'password';
require_once __DIR__ . '/includes/header.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $currentPass = (string) ($_POST['current_password'] ?? '');
    $newPass     = (string) ($_POST['new_password'] ?? '');
    $confirmPass = (string) ($_POST['confirm_password'] ?? '');

    $user = Database::fetch('SELECT id, password_hash FROM admin_users WHERE id = ?', [Auth::id()]);
    if (!$user || !password_verify($currentPass, $user['password_hash'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($newPass) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'New passwords do not match.';
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        Database::execute('UPDATE admin_users SET password_hash = ? WHERE id = ?', [$hash, Auth::id()]);
        Auth::logActivity(Auth::id(), 'password_changed', 'admin_user', Auth::id(), 'Updated own password');
        Helpers::setFlash('success', 'Password updated successfully.');
        Helpers::redirect(admin_url('change-password.php'));
    }
}
?>
<div class="be-admin-card card" style="max-width: 520px;">
    <div class="card-header">Update Your Password</div>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">New Password (min 8 chars)</label>
                <input type="password" name="new_password" class="form-control" required minlength="8">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" required minlength="8">
            </div>
            <button type="submit" class="btn btn-primary" style="background:#142D46;border-color:#142D46;">Change Password</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
