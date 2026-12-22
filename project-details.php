<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = Validator::cleanString($_GET['slug'] ?? '', 200);
$project = Database::fetch('SELECT * FROM projects WHERE slug = ? AND status = "published" LIMIT 1', [$slug]);

if (!$project) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$images = Database::fetchAll('SELECT * FROM project_images WHERE project_id = ? ORDER BY display_order ASC, id ASC', [(int) $project['id']]);

$activeNav = 'projects';
$seoMeta = [
    'title'       => $project['seo_title'] ?: ($project['title'] . ' | Brothers Elevator'),
    'description' => $project['meta_description'] ?: ($project['short_description'] ?? ''),
    'canonical'   => url('projects/' . $project['slug']),
    'image'       => $project['featured_image'] ?: 'assets/images/og-default.svg',
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Projects', 'url' => url('projects')],
        ['label' => $project['title'], 'url' => url('projects/' . $project['slug'])],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('projects')) ?>">Projects</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($project['title']) ?></li>
            </ol>
        </nav>
        <h1><?= e($project['title']) ?></h1>
        <p class="text-light opacity-75 mb-0">
            <i class="bi bi-geo-alt me-1"></i><?= e($project['location']) ?>
            <?php if (!empty($project['elevator_type'])): ?>
                &nbsp;|&nbsp; <?= e($project['elevator_type']) ?>
            <?php endif; ?>
        </p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8">
                <img src="<?= e(asset($project['featured_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>"
                     alt="<?= e($project['title']) ?>"
                     class="img-fluid rounded-3 shadow-sm mb-4 w-100">

                <h2 class="h4 mb-3">Project Overview</h2>
                <div class="text-secondary mb-4">
                    <?= Validator::sanitizeHtml($project['full_description'] ?: '<p>' . e($project['short_description']) . '</p>') ?>
                </div>

                <?php if (!empty($images)): ?>
                    <h3 class="h5 mb-3">Project Photographs</h3>
                    <div class="row g-3">
                        <?php foreach ($images as $img): ?>
                            <div class="col-sm-6 col-md-4">
                                <a href="<?= e(asset($img['image_path'])) ?>"
                                   class="be-gallery-item d-block"
                                   data-lightbox-src="<?= e(asset($img['image_path'])) ?>"
                                   data-lightbox-title="<?= e($img['caption'] ?: $project['title']) ?>">
                                    <img src="<?= e(asset($img['image_path'])) ?>" alt="<?= e($img['caption'] ?: $project['title']) ?>">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="be-card p-4">
                    <h3 class="h5 mb-3">Project Details</h3>
                    <ul class="list-unstyled small mb-4">
                        <li class="py-2 border-bottom d-flex justify-content-between"><span class="text-muted">Location</span><strong><?= e($project['location']) ?></strong></li>
                        <li class="py-2 border-bottom d-flex justify-content-between"><span class="text-muted">Category</span><strong><?= e($project['project_category'] ?: '—') ?></strong></li>
                        <li class="py-2 border-bottom d-flex justify-content-between"><span class="text-muted">Elevator Type</span><strong><?= e($project['elevator_type'] ?: '—') ?></strong></li>
                        <li class="py-2 d-flex justify-content-between"><span class="text-muted">Completion Year</span><strong><?= e($project['completion_year'] ?: '—') ?></strong></li>
                    </ul>
                    <a href="<?= e(url('request-quote')) ?>" class="btn btn-be-gold w-100">Request Similar Quote</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
