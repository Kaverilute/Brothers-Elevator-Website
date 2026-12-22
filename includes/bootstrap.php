<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Helpers.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Uploader.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/Seo.php';
require_once __DIR__ . '/functions.php';

// Send baseline security headers
if (!headers_sent() && PHP_SAPI !== 'cli') {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

Auth::startSecureSession();

// Verify installation state for web requests (skip when inside /installation/)
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (PHP_SAPI !== 'cli' && !str_contains($scriptPath, '/installation/')) {
    $isReady = false;
    try {
        $isReady = Database::isSchemaReady();
    } catch (Throwable) {
        $isReady = false;
    }

    if (!$isReady) {
        if (!file_exists(INSTALL_LOCK_FILE)) {
            $base = rtrim(BASE_URL, '/');
            Helpers::redirect(($base !== '' ? $base : '') . '/installation/');
        }
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Setup Required</title></head><body style="font-family:sans-serif;padding:2rem;"><h1>Brothers Elevator Setup Required</h1><p>Database connection or schema is not ready. Please check <code>config/database.php</code> or import <code>database/database.sql</code>.</p></body></html>';
        exit;
    }
}
