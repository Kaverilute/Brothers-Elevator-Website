<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (Settings::seo('sitemap_enabled', '1') !== '1') {
    http_response_code(404);
    exit;
}

header('Content-Type: application/xml; charset=utf-8');

$staticRoutes = ['', 'about-us', 'products', 'services', 'industries', 'projects', 'gallery', 'blog', 'contact-us', 'request-quote', 'privacy-policy', 'terms-and-conditions'];
$products = Database::fetchAll('SELECT slug, updated_at FROM products WHERE status = "published"');
$services = Database::fetchAll('SELECT slug, updated_at FROM services WHERE status = "published"');
$projects = Database::fetchAll('SELECT slug, updated_at FROM projects WHERE status = "published"');
$blogs = Database::fetchAll('SELECT slug, updated_at FROM blogs WHERE status = "published"');
$customPages = Database::fetchAll('SELECT slug, updated_at FROM pages WHERE status = "published" AND page_type = "custom"');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$printUrl = static function (string $loc, ?string $lastmod = null, string $priority = '0.8'): void {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
    if ($lastmod) {
        echo '    <lastmod>' . date('Y-m-d', strtotime($lastmod)) . "</lastmod>\n";
    }
    echo "    <priority>{$priority}</priority>\n";
    echo "  </url>\n";
};

foreach ($staticRoutes as $r) {
    $printUrl(url($r), null, $r === '' ? '1.0' : '0.8');
}
foreach ($products as $row) {
    $printUrl(url('products/' . $row['slug']), $row['updated_at'], '0.9');
}
foreach ($services as $row) {
    $printUrl(url('services/' . $row['slug']), $row['updated_at'], '0.8');
}
foreach ($projects as $row) {
    $printUrl(url('projects/' . $row['slug']), $row['updated_at'], '0.7');
}
foreach ($blogs as $row) {
    $printUrl(url('blog/' . $row['slug']), $row['updated_at'], '0.7');
}
foreach ($customPages as $row) {
    $printUrl(url($row['slug']), $row['updated_at'], '0.6');
}

echo '</urlset>';
