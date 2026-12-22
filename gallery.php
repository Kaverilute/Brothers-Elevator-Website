<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$items = Database::fetchAll('SELECT * FROM gallery WHERE status = "published" ORDER BY display_order ASC, id DESC');
$categories = GALLERY_CATEGORIES;

$activeNav = 'gallery';
$seoMeta = [
    'title'       => 'Gallery | Brothers Elevator — Elevator Cabins, Installations & Engineering',
    'description' => 'Browse elevator cabin designs, installation visuals, machinery concepts and maintenance showcases from Brothers Elevator.',
    'canonical'   => url('gallery'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Gallery', 'url' => url('gallery')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Gallery</li>
            </ol>
        </nav>
        <h1>Visual Gallery</h1>
        <p class="text-light opacity-75 mb-0">Explore cabin design concepts, engineering systems and service operations.</p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="d-flex flex-wrap gap-2 justify-content-center mb-4">
            <button type="button" class="btn btn-sm btn-be-primary active" data-gallery-filter="all">All</button>
            <?php foreach ($categories as $cat): ?>
                <button type="button" class="btn btn-sm btn-be-outline" data-gallery-filter="<?= e($cat) ?>"><?= e($cat) ?></button>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($items)): ?>
            <div class="row g-4">
                <?php foreach ($items as $item): ?>
                    <div class="col-sm-6 col-lg-4" data-gallery-category="<?= e($item['category']) ?>">
                        <div class="be-gallery-item h-100 d-flex flex-column">
                            <a href="<?= e(asset($item['image_path'])) ?>"
                               data-lightbox-src="<?= e(asset($item['image_path'])) ?>"
                               data-lightbox-title="<?= e($item['title']) ?>"
                               data-lightbox-desc="<?= e($item['description'] ?? '') ?>"
                               class="d-block">
                                <img src="<?= e(asset($item['image_path'])) ?>"
                                     alt="<?= e($item['alt_text'] ?: $item['title']) ?>"
                                     loading="lazy">
                            </a>
                            <div class="p-3 bg-white flex-grow-1">
                                <span class="badge bg-light text-dark border mb-2"><?= e($item['category']) ?></span>
                                <h2 class="h6 mb-1"><?= e($item['title']) ?></h2>
                                <?php if (!empty($item['description'])): ?>
                                    <p class="text-muted small mb-0"><?= e($item['description']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="be-card p-5 text-center">
                <h2 class="h5 mb-2">Gallery Updates Coming Soon</h2>
                <p class="text-muted mb-0">New installation and cabin showcase images will appear here once published.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
