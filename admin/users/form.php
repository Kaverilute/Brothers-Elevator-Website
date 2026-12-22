<?php
declare(strict_types=1);

$adminPageTitle = 'Admin User Editor';
$activeAdminNav = 'users';
$requiredPermission = 'manage_users';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$user = $id > 0 ? Database::fetch('SELECT * FROM admin_users WHERE id = ? LIMIT 1', [$id]) : null;
$roles = Database::fetchAll('SELECT * FROM roles ORDER BY id ASC');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $fullName = Validator::cleanString($_POST['full_name'] ?? '', 120);
    $username = Validator::cleanString($_POST['username'] ?? '', 60);
    $email    = Validator::cleanString($_POST['email'] ?? '', 150);
    $roleId   = (int) ($_POST['role_id'] ?? 2);
    $status   = ($_POST['status'] ?? 'active') === 'disabled' ? 'disabled' : 'active';
    $password = (string) ($_POST['password'] ?? '');

    if ($fullName === '' || $username === '' || !Validator::isValidEmail($email)) {
        $error = 'Full name, username and valid email are required.';
    } elseif ($id === 0 && strlen($password) < 8) {
        $error = 'Password (minimum 8 characters) is required for new users.';
    } elseif ($id > 0 && $password !== '' && strlen($password) < 8) {
        $error = 'New password must be at least 8 characters.';
    } else {
        $dup = Database::fetchColumn(
            'SELECT COUNT(*) FROM admin_users WHERE (username = ? OR email = ?) AND id != ?',
            [$username, $email, $id]
        );
        if ((int) $dup > 0) {
            $error = 'Username or email is already in use.';
        } else {
            if ($id > 0) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    Database::execute('UPDATE admin_users SET role_id=?, username=?, email=?, full_name=?, password_hash=?, status=? WHERE id=?',
                        [$roleId, $username, $email, $fullName, $hash, $status, $id]);
                } else {
                    Database::execute('UPDATE admin_users SET role_id=?, username=?, email=?, full_name=?, status=? WHERE id=?',
                        [$roleId, $username, $email, $fullName, $status, $id]);
                }
                Auth::logActivity(Auth::id(), 'admin_user_updated', 'admin_user', $id, 'Updated user: ' . $username);
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $newId = Database::insert('INSERT INTO admin_users (role_id, username, email, full_name, password_hash, status) VALUES (?, ?, ?, ?, ?, ?)',
                    [$roleId, $username, $email, $fullName, $hash, $status]);
                Auth::logActivity(Auth::id(), 'admin_user_created', 'admin_user', $newId, 'Created user: ' . $username);
            }
            Helpers::setFlash('success', 'Admin user saved.');
            Helpers::redirect(admin_url('users/index.php'));
        }
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('users/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Users</a></div>
<form method="post" class="be-admin-card card p-4" style="max-width: 620px;">
    <?= Csrf::field() ?>
    <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control" required value="<?= e($user['full_name'] ?? $_POST['full_name'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Username *</label><input type="text" name="username" class="form-control" required value="<?= e($user['username'] ?? $_POST['username'] ?? '') ?>"></div>
        <div class="col-md-12"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control" required value="<?= e($user['email'] ?? $_POST['email'] ?? '') ?>"></div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Role *</label>
            <select name="role_id" class="form-select">
                <?php foreach ($roles as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int) ($user['role_id'] ?? 2) === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="active" <?= ($user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="disabled" <?= ($user['status'] ?? '') === 'disabled' ? 'selected' : '' ?>>Disabled</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold"><?= $id > 0 ? 'Reset Password (leave blank to keep current)' : 'Password (min 8 chars) *' ?></label>
            <input type="password" name="password" class="form-control" <?= $id === 0 ? 'required' : '' ?> minlength="8" autocomplete="new-password">
        </div>
        <div class="col-12"><button type="submit" class="btn btn-primary" style="background:#142D46;">Save Admin User</button></div>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
