<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$token = Validator::cleanString($_GET['token'] ?? $_POST['token'] ?? '', 128);
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$resetRow = $tokenHash !== '' ? Database::fetch(
    'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1',
    [$tokenHash]
) : null;

$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRow) {
    Csrf::verifyOrFail();
    $pass = (string) ($_POST['password'] ?? '');
    $conf = (string) ($_POST['password_confirm'] ?? '');

    if (strlen($pass) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pass !== $conf) {
        $error = 'Passwords do not match.';
    } else {
        $newHash = password_hash($pass, PASSWORD_DEFAULT);
        Database::execute('UPDATE admin_users SET password_hash = ?, remember_token_hash = NULL WHERE id = ?', [$newHash, (int) $resetRow['admin_user_id']]);
        Database::execute('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [(int) $resetRow['id']]);
        Auth::logActivity((int) $resetRow['admin_user_id'], 'password_reset_completed', 'admin_user', (int) $resetRow['admin_user_id'], 'Admin reset password via email token');
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Set New Password | Brothers Elevator Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width: 440px;">
    <div class="card border-0 shadow-sm p-4">
        <h1 class="h5 mb-3" style="color:#142D46;">Set New Password</h1>
        <?php if ($done): ?>
            <div class="alert alert-success small">Your password has been updated successfully.</div>
            <a href="<?= e(admin_url('login.php')) ?>" class="btn btn-primary w-100" style="background:#142D46;border-color:#142D46;">Proceed to Login</a>
        <?php elseif (!$resetRow): ?>
            <div class="alert alert-danger small">This password reset link is invalid or has expired.</div>
            <a href="<?= e(admin_url('forgot-password.php')) ?>" class="btn btn-outline-secondary w-100">Request a New Link</a>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
            <form method="post">
                <?= Csrf::field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">New Password (min 8 chars)</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Confirm New Password</label>
                    <input type="password" name="password_confirm" class="form-control" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary w-100" style="background:#142D46;border-color:#142D46;">Update Password</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
