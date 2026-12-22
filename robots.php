<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
$allowIndex = Settings::seo('robots_index', '1') === '1';

if ($allowIndex) {
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /admin/\n";
    echo "Disallow: /config/\n";
    echo "Disallow: /includes/\n";
    echo "Disallow: /database/\n";
    echo "Disallow: /storage/\n";
    echo "Disallow: /installation/\n";
    echo "Disallow: /uploads/documents/\n\n";
} else {
    echo "User-agent: *\n";
    echo "Disallow: /\n\n";
}

echo 'Sitemap: ' . url('sitemap.xml') . "\n";
