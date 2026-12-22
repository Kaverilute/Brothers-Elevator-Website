<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = Validator::cleanString($_GET['slug'] ?? '', 180);
$page = Database::fetch('SELECT * FROM pages WHERE slug = ? AND status = "published" AND page_type = "custom" LIMIT 1', [$slug]);

if (!$page) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$seoMeta = [
    'title'       => $page['seo_title'] ?: ($page['title'] . ' | Brothers Elevator'),
    'description' => $page['meta_description'] ?: '',
    'canonical'   => url($page['slug']),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => $page['title'], 'url' => url($page['slug'])],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>
<section class="be-page-header">
    <div class="container">
        <h1><?= e($page['hero_title'] ?: $page['title']) ?></h1>
        <?php if (!empty($page['hero_subtitle'])): ?>
            <p class="text-light opacity-75 mb-0"><?= e($page['hero_subtitle']) ?></p>
        <?php endif; ?>
    </div>
</section>
<section class="be-section">
    <div class="container">
        <div class="be-card p-4 p-lg-5">
            <?= Validator::sanitizeHtml($page['content_html'] ?? '') ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
