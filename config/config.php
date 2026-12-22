<?php
declare(strict_types=1);

require_once __DIR__ . '/constants.php';

$dbConfig = file_exists(__DIR__ . '/database.php') ? require __DIR__ . '/database.php' : [];

define('DB_HOST', $dbConfig['host'] ?? '127.0.0.1');
define('DB_PORT', (string) ($dbConfig['port'] ?? '3306'));
define('DB_NAME', $dbConfig['dbname'] ?? 'u641611770_brothers');
define('DB_USER', $dbConfig['username'] ?? 'u641611770_brothers');
define('DB_PASS', $dbConfig['password'] ?? 'brotherS@125');
define('DB_CHARSET', $dbConfig['charset'] ?? 'utf8mb4');
define('APP_KEY', $dbConfig['app_key'] ?? 'change-this-to-a-random-64-char-hex-key-before-production-use');
define('CLEAN_URLS', (bool) ($dbConfig['clean_urls'] ?? true));

// Environment detection
$hostName = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = str_contains($hostName, 'localhost') || str_contains($hostName, '127.0.0.1');
define('IS_LOCAL', $isLocal);

// Error reporting: log everything, never display raw errors in production
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (!is_dir(LOG_PATH)) {
    @mkdir(LOG_PATH, 0755, true);
}
ini_set('error_log', LOG_PATH . '/php_errors.log');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Detect Base URL dynamically if not explicitly configured
if (!empty($dbConfig['app_url'])) {
    define('BASE_URL', rtrim($dbConfig['app_url'], '/'));
} else {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
    $rootPathNorm = str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH);
    $subPath = '';
    if ($docRoot !== '' && str_starts_with(strtolower($rootPathNorm), strtolower($docRoot))) {
        $subPath = substr($rootPathNorm, strlen($docRoot));
    }
    $subPath = '/' . trim($subPath, '/');
    if ($subPath === '/') {
        $subPath = '';
    }
    if (PHP_SAPI === 'cli') {
        define('BASE_URL', '');
    } else {
        define('BASE_URL', $scheme . '://' . $hostName . $subPath);
    }
}
