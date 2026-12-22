<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = Database::fetch('SELECT * FROM pages WHERE slug = "terms-and-conditions" LIMIT 1') ?? [];
$seoMeta = [
    'title'       => $page['seo_title'] ?: 'Terms and Conditions | Brothers Elevator',
    'description' => $page['meta_description'] ?: 'Terms and Conditions for Brothers Elevator.',
    'canonical'   => url('terms-and-conditions'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Terms and Conditions', 'url' => url('terms-and-conditions')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>
<section class="be-page-header">
    <div class="container">
        <h1><?= e($page['hero_title'] ?? 'Terms and Conditions') ?></h1>
        <p class="text-light opacity-75 mb-0"><?= e($page['hero_subtitle'] ?? '') ?></p>
    </div>
</section>
<section class="be-section">
    <div class="container">
        <div class="be-card p-4 p-lg-5">
            <?= Validator::sanitizeHtml($page['content_html'] ?? '<p>Terms and conditions details.</p>') ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
