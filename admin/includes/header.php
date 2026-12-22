<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    ob_start();
}

require_once __DIR__ . '/../../includes/bootstrap.php';

Auth::requireAuth();
if (!empty($requiredPermission)) {
    Auth::requirePermission((string) $requiredPermission);
}
$currentUser = Auth::user();
$adminPageTitle = $adminPageTitle ?? 'Admin Dashboard';
$activeAdminNav = $activeAdminNav ?? 'dashboard';
$flashes = Helpers::getFlashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminPageTitle) ?> | Brothers Elevator Admin</title>
    <link rel="icon" href="<?= e(asset(Settings::get('favicon_path', 'assets/images/favicon.svg'))) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="be-admin-body">
<div class="be-admin-wrapper">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="be-admin-main">
        <header class="be-admin-topbar no-print">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" id="beSidebarToggle" aria-label="Toggle Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 mb-0" style="font-family: Montserrat, Arial, sans-serif; color: #142D46;">
                    <?= e($adminPageTitle) ?>
                </h1>
            </div>

            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <a href="<?= e(url('')) ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="View Website">
                    <i class="bi bi-box-arrow-up-right"></i><span class="d-none d-sm-inline ms-1">View Website</span>
                </a>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i><span class="d-none d-sm-inline"><?= e($currentUser['full_name']) ?></span>
                        <span class="badge bg-secondary ms-1 d-none d-md-inline"><?= e($currentUser['role_name']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= e(admin_url('change-password.php')) ?>"><i class="bi bi-key me-2"></i>Change Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= e(admin_url('logout.php')) ?>">
                                <?= Csrf::field() ?>
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <div class="be-admin-content">
            <?php foreach ($flashes as $fl): ?>
                <div class="alert alert-<?= e($fl['type'] === 'error' ? 'danger' : $fl['type']) ?> alert-dismissible fade show">
                    <?= e($fl['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
