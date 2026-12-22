<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = Database::fetch('SELECT * FROM pages WHERE slug = "about-us" LIMIT 1') ?? [];
$data = json_decode($page['content_json'] ?? '{}', true) ?: [];
$homePage = Database::fetch('SELECT content_json FROM pages WHERE slug = "home" LIMIT 1') ?? [];
$homeData = json_decode($homePage['content_json'] ?? '{}', true) ?: [];

$activeNav = 'about-us';
$seoMeta = [
    'title'       => $page['seo_title'] ?: 'About Us | Brothers Elevator',
    'description' => $page['meta_description'] ?: 'About Brothers Elevator in Nashik, Maharashtra.',
    'canonical'   => url('about-us'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'About Us', 'url' => url('about-us')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">About Us</li>
            </ol>
        </nav>
        <h1><?= e($page['hero_title'] ?? 'Engineering Reliable Vertical Mobility for Over a Decade') ?></h1>
        <p class="text-light opacity-75 mb-0"><?= e($page['hero_subtitle'] ?? 'Based in Nashik, Maharashtra, India.') ?></p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="be-eyebrow">Company Overview</span>
                <h2 class="be-section-title">About Brothers Elevator</h2>
                <p class="text-secondary mb-3"><?= e($data['company_intro'] ?? '') ?></p>
                <p class="text-secondary mb-4"><?= e($data['company_background'] ?? '') ?></p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(url('products')) ?>" class="btn btn-be-primary">Explore Products</a>
                    <a href="<?= e(url('request-quote')) ?>" class="btn btn-be-gold">Request a Quote</a>
                </div>
            </div>
            <div class="col-lg-6">
                <img src="<?= e(asset('assets/images/about-engineering.svg?v=2')) ?>" alt="Brothers Elevator Engineering" class="img-fluid rounded-3 shadow-sm" width="640" height="460">
            </div>
        </div>
    </div>
</section>

<section class="be-section be-section-light">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="be-card h-100 p-4 p-lg-5">
                    <div class="be-feature-icon"><i class="bi bi-bullseye"></i></div>
                    <h2 class="h4 mb-3">Our Mission</h2>
                    <p class="text-secondary mb-0">
                        <?= e($data['mission'] ?? 'To provide reliable, affordable and quality-focused elevator solutions that improve accessibility, convenience and vertical transportation.') ?>
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="be-card h-100 p-4 p-lg-5">
                    <div class="be-feature-icon"><i class="bi bi-eye"></i></div>
                    <h2 class="h4 mb-3">Our Vision</h2>
                    <p class="text-secondary mb-0">
                        <?= e($data['vision'] ?? 'To become a trusted name in the elevator industry through innovation, customer satisfaction, quality and dependable service.') ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="be-eyebrow">What Guides Us</span>
            <h2 class="be-section-title">Our Core Values</h2>
        </div>

        <div class="row g-4 justify-content-center">
            <?php foreach (($data['core_values'] ?? []) as $val): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="be-card h-100 p-4">
                        <h3 class="h6 text-warning text-uppercase mb-2"><?= e($val['title'] ?? '') ?></h3>
                        <p class="text-muted small mb-0"><?= e($val['desc'] ?? '') ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="be-section be-section-light">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="be-eyebrow">Our Strengths</span>
            <h2 class="be-section-title">Why Choose Brothers Elevator</h2>
        </div>
        <div class="row g-4">
            <?php foreach (($homeData['why_choose_us'] ?? []) as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="be-card h-100 p-4">
                        <div class="be-feature-icon"><i class="bi <?= e($item['icon'] ?? 'bi-check-circle') ?>"></i></div>
                        <h3 class="h5 mb-2"><?= e($item['title'] ?? '') ?></h3>
                        <p class="text-muted small mb-0"><?= e($item['desc'] ?? '') ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="be-card p-4 p-lg-5">
            <span class="be-eyebrow">Quality Assurance</span>
            <h2 class="h3 mb-3">Our Commitment to Quality</h2>
            <p class="text-secondary mb-4"><?= e($data['commitment_to_quality'] ?? '') ?></p>
            <a href="<?= e(url('contact-us')) ?>" class="btn btn-be-primary">Speak With Our Team</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
