<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $email = Validator::cleanString($_POST['email'] ?? '', 150);

    if (!Validator::isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $user = Database::fetch('SELECT id, full_name, email FROM admin_users WHERE email = ? AND status = "active" LIMIT 1', [$email]);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expires = date('Y-m-d H:i:s', time() + 3600);

            Database::insert(
                'INSERT INTO password_resets (admin_user_id, token_hash, expires_at) VALUES (?, ?, ?)',
                [(int) $user['id'], $tokenHash, $expires]
            );

            $resetUrl = admin_url('reset-password.php?token=' . urlencode($token));
            $html = '<p>Hello ' . e($user['full_name']) . ',</p>'
                . '<p>A password reset was requested for your Brothers Elevator admin account. Click the link below within 1 hour:</p>'
                . '<p><a href="' . e($resetUrl) . '">' . e($resetUrl) . '</a></p>'
                . '<p>If you did not request this, you can safely ignore this email.</p>';

            Mailer::send($user['email'], 'Admin Password Reset | Brothers Elevator', $html);
            Auth::logActivity((int) $user['id'], 'password_reset_requested', 'admin_user', (int) $user['id'], 'Password reset link generated');
        }
        $message = 'If an active admin account matches that email, password reset instructions have been sent.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Forgot Password | Brothers Elevator Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width: 440px;">
    <div class="card border-0 shadow-sm p-4">
        <h1 class="h5 mb-2" style="color:#142D46;">Reset Admin Password</h1>
        <p class="small text-muted mb-3">Enter your registered admin email address to receive a password reset link (requires SMTP or server mail configuration).</p>
        <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
        <?php if ($message): ?><div class="alert alert-success small"><?= e($message) ?></div><?php endif; ?>
        <form method="post">
            <?= Csrf::field() ?>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Admin Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100" style="background:#142D46;border-color:#142D46;">Send Reset Link</button>
        </form>
        <div class="text-center mt-3">
            <a href="<?= e(admin_url('login.php')) ?>" class="small text-decoration-none">&larr; Back to Login</a>
        </div>
    </div>
</div>
</body>
</html>
