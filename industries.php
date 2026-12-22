<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$industries = Database::fetchAll('SELECT * FROM industries WHERE status = "published" ORDER BY display_order ASC, id ASC');

$activeNav = 'industries';
$seoMeta = [
    'title'       => 'Industries We Serve | Brothers Elevator — Nashik, Maharashtra',
    'description' => 'Tailored elevator solutions for residential buildings, commercial towers, builders, hospitals, factories, government buildings, homeowners, hotels and malls.',
    'canonical'   => url('industries'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Industries', 'url' => url('industries')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Industries</li>
            </ol>
        </nav>
        <h1>Industries We Serve</h1>
        <p class="text-light opacity-75 mb-0">Application-specific vertical mobility solutions across Nashik and Maharashtra.</p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($industries as $ind): ?>
                <div class="col-md-6">
                    <article class="be-card h-100 d-flex flex-column">
                        <div class="row g-0 h-100">
                            <div class="col-sm-5 bg-light">
                                <img src="<?= e(asset($ind['image_path'] ?: 'assets/images/industries/industry-residential.svg')) ?>"
                                     alt="<?= e($ind['name']) ?>"
                                     class="w-100 h-100 object-fit-cover" style="min-height: 220px;" width="500" height="320" loading="lazy">
                            </div>
                            <div class="col-sm-7 p-4 d-flex flex-column">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <i class="bi <?= e($ind['icon_class'] ?: 'bi-building') ?> text-warning fs-4"></i>
                                    <h2 class="h5 mb-0"><?= e($ind['name']) ?></h2>
                                </div>
                                <p class="text-muted small mb-2"><?= e($ind['short_description']) ?></p>
                                <?php if (!empty($ind['full_description'])): ?>
                                    <div class="text-secondary small mb-3 flex-grow-1">
                                        <?= Validator::sanitizeHtml($ind['full_description']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($ind['suitable_elevators'])): ?>
                                    <div class="small mb-3">
                                        <span class="fw-semibold text-dark">Suitable Elevators:</span>
                                        <span class="text-muted"><?= e($ind['suitable_elevators']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <a href="<?= e(url('request-quote')) ?>?building=<?= urlencode($ind['name']) ?>" class="btn btn-sm btn-be-gold align-self-start">
                                    Request Quote
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
