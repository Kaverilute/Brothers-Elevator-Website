<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    Auth::logout(true);
    Helpers::setFlash('success', 'You have been logged out securely.');
}
Helpers::redirect(admin_url('login.php'));
