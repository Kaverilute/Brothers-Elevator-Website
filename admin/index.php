<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Auth::checkRememberMe();
if (Auth::check()) {
    Helpers::redirect(admin_url('dashboard.php'));
}
Helpers::redirect(admin_url('login.php'));
