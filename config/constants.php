<?php
declare(strict_types=1);

define('APP_NAME', 'Brothers Elevator');
define('APP_VERSION', '1.0.0');

// Directory paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('CACHE_PATH', STORAGE_PATH . '/cache');
define('INSTALL_LOCK_FILE', CONFIG_PATH . '/installed.lock');

// Upload constraints
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024);     // 5 MB
define('MAX_DOCUMENT_SIZE', 10 * 1024 * 1024); // 10 MB

define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

define('ALLOWED_DOC_MIMES', [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
]);

// Security constants
define('SESSION_IDLE_TIMEOUT', 3600); // 60 minutes
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('REMEMBER_ME_DAYS', 14);

// Enquiry statuses
define('ENQUIRY_STATUSES', [
    'New',
    'Contacted',
    'Follow-up',
    'Quotation Sent',
    'Converted',
    'Closed',
]);

// Gallery categories
define('GALLERY_CATEGORIES', [
    'Elevator Cabins',
    'Installations',
    'Machinery',
    'Completed Projects',
    'Team',
    'Maintenance',
]);
