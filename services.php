<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$services = Database::fetchAll('SELECT * FROM services WHERE status = "published" ORDER BY display_order ASC, id ASC');

$activeNav = 'services';
$seoMeta = [
    'title'       => 'Elevator Installation, Repair & AMC Services | Brothers Elevator',
    'description' => 'Complete elevator lifecycle services in Nashik and Maharashtra: New Elevator Installation, Repair & Maintenance, and Annual Maintenance Contracts (AMC).',
    'canonical'   => url('services'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Services', 'url' => url('services')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Services</li>
            </ol>
        </nav>
        <h1>Our Elevator Services</h1>
        <p class="text-light opacity-75 mb-0">End-to-end support from site evaluation and installation to preventive AMC care.</p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($services as $srv): ?>
                <div class="col-lg-4">
                    <div class="be-card h-100 d-flex flex-column">
                        <div class="be-card-img-wrap">
                            <img src="<?= e(asset($srv['main_image'] ?: 'assets/images/services/service-installation.svg')) ?>" alt="<?= e($srv['name']) ?>" width="600" height="400" loading="lazy">
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="be-feature-icon"><i class="bi <?= e($srv['icon_class'] ?: 'bi-gear') ?>"></i></div>
                            <h2 class="h4 mb-2"><?= e($srv['name']) ?></h2>
                            <p class="text-muted mb-4 flex-grow-1"><?= e($srv['short_description']) ?></p>
                            <div class="d-flex gap-2">
                                <a href="<?= e(url('services/' . $srv['slug'])) ?>" class="btn btn-be-primary flex-fill">Service Details</a>
                                <a href="<?= e(url('contact-us')) ?>?service=<?= urlencode($srv['slug']) ?>" class="btn btn-be-outline flex-fill">Enquire</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
