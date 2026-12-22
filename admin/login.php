<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
Auth::checkRememberMe();
if (Auth::check()) {
    Helpers::redirect(admin_url('dashboard.php'));
}
// If no admin user exists yet, direct to installation wizard
$adminCount = (int) Database::fetchColumn('SELECT COUNT(*) FROM admin_users');
if ($adminCount === 0 && !file_exists(INSTALL_LOCK_FILE)) {
    Helpers::redirect(url('installation/index.php?step=4'));
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $identifier = Validator::cleanString($_POST['username'] ?? '', 150);
    $password = (string) ($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if ($identifier === '' || $password === '') {
        $error = 'Please enter both username/email and password.';
    } else {
        $result = Auth::login($identifier, $password, $remember);
        if ($result['success']) {
            Helpers::redirect(admin_url('dashboard.php'));
        }
        $error = $result['message'];
    }
}

$flashes = Helpers::getFlashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login | Brothers Elevator</title>
    <link rel="icon" href="<?= e(asset(Settings::get('favicon_path', 'assets/images/favicon.svg'))) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
    <style>
        body { background: linear-gradient(135deg, #0D1F32 0%, #142D46 100%); min-height: 100vh; display: flex; align-items: center; font-family: Inter, Arial, sans-serif; }
        .be-login-card { max-width: 430px; width: 100%; margin: 1.5rem auto; border-radius: 12px; border: 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="card be-login-card shadow-lg">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="<?= e(asset(Settings::get('company_logo', 'assets/images/logo-brothers-elevator.svg'))) ?>" alt="Brothers Elevator" style="height: 44px;">
                <h1 class="h5 mt-3 mb-1 fw-bold" style="color: #142D46;">Admin Dashboard Login</h1>
                <p class="small text-muted mb-0">Authorized Brothers Elevator personnel only</p>
            </div>

            <?php foreach ($flashes as $fl): ?>
                <div class="alert alert-<?= e($fl['type'] === 'error' ? 'danger' : $fl['type']) ?> small"><?= e($fl['message']) ?></div>
            <?php endforeach; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger small"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= e(admin_url('login.php')) ?>">
                <?= Csrf::field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username or Email</label>
                    <input type="text" name="username" class="form-control" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="loginPassword">Password</label>
                    <div class="input-group">
                        <input type="password" id="loginPassword" name="password" class="form-control" required>
                        <button type="button" class="btn btn-outline-secondary" id="togglePassword" aria-label="Show password" aria-pressed="false" title="Show password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="rememberCheck">
                        <label class="form-check-label small" for="rememberCheck">Remember me</label>
                    </div>
                    <a href="<?= e(admin_url('forgot-password.php')) ?>" class="small text-decoration-none">Forgot password?</a>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2" style="background:#142D46;border-color:#142D46;">
                    <i class="bi bi-shield-lock me-1"></i>Sign In
                </button>
            </form>

            <div class="text-center mt-4">
                <a href="<?= e(url('')) ?>" class="small text-muted text-decoration-none">&larr; Back to Public Website</a>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var toggleBtn = document.getElementById('togglePassword');
    var passwordInput = document.getElementById('loginPassword');
    if (!toggleBtn || !passwordInput) return;

    toggleBtn.addEventListener('click', function () {
        var isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        toggleBtn.setAttribute('title', isHidden ? 'Hide password' : 'Show password');
        var icon = toggleBtn.querySelector('i');
        if (icon) {
            icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
    });
})();
</script>
</body>
</html>
