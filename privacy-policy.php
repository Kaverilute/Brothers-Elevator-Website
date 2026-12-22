<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = Database::fetch('SELECT * FROM pages WHERE slug = "privacy-policy" LIMIT 1') ?? [];
$seoMeta = [
    'title'       => $page['seo_title'] ?: 'Privacy Policy | Brothers Elevator',
    'description' => $page['meta_description'] ?: 'Privacy Policy for Brothers Elevator.',
    'canonical'   => url('privacy-policy'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Privacy Policy', 'url' => url('privacy-policy')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>
<section class="be-page-header">
    <div class="container">
        <h1><?= e($page['hero_title'] ?? 'Privacy Policy') ?></h1>
        <p class="text-light opacity-75 mb-0"><?= e($page['hero_subtitle'] ?? '') ?></p>
    </div>
</section>
<section class="be-section">
    <div class="container">
        <div class="be-card p-4 p-lg-5">
            <?= Validator::sanitizeHtml($page['content_html'] ?? '<p>Privacy policy details.</p>') ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
