<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/enquiry_handler.php';

$slug = Validator::cleanString($_GET['slug'] ?? '', 180);
$service = Database::fetch('SELECT * FROM services WHERE slug = ? AND status = "published" LIMIT 1', [$slug]);

if (!$service) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$formResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formResult = EnquiryHandler::processSubmission('service', false);
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($formResult);
        exit;
    }
}

$sections = json_decode($service['sections_json'] ?? '[]', true) ?: [];
$otherServices = Database::fetchAll('SELECT name, slug FROM services WHERE status = "published" AND id != ? ORDER BY display_order ASC', [(int) $service['id']]);
$products = Database::fetchAll('SELECT id, name FROM products WHERE status = "published" ORDER BY display_order ASC');

$activeNav = 'services';
$seoMeta = [
    'title'       => $service['seo_title'] ?: ($service['name'] . ' | Brothers Elevator'),
    'description' => $service['meta_description'] ?: $service['short_description'],
    'canonical'   => url('services/' . $service['slug']),
    'image'       => $service['main_image'] ?: 'assets/images/og-default.svg',
];
$serviceSchema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Service',
    'name'        => $service['name'],
    'description' => $service['short_description'],
    'provider'    => [
        '@type' => 'Organization',
        'name'  => Settings::get('company_name', 'Brothers Elevator'),
    ],
    'areaServed'  => 'Nashik, Maharashtra, India',
];
$schemaScripts = [
    Seo::organizationSchema(),
    $serviceSchema,
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Services', 'url' => url('services')],
        ['label' => $service['name'], 'url' => url('services/' . $service['slug'])],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('services')) ?>">Services</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($service['name']) ?></li>
            </ol>
        </nav>
        <h1><?= e($service['name']) ?></h1>
        <p class="text-light opacity-75 mb-0"><?= e($service['short_description']) ?></p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <img src="<?= e(asset($service['main_image'] ?: 'assets/images/services/service-installation.svg')) ?>"
                     alt="<?= e($service['name']) ?>"
                     class="img-fluid rounded-3 shadow-sm mb-4 w-100" width="600" height="400">

                <h2 class="h3 mb-3">Service Overview</h2>
                <div class="text-secondary mb-4">
                    <?= Validator::sanitizeHtml($service['overview'] ?: '') ?>
                </div>

                <?php if (!empty($sections)): ?>
                    <div class="row g-3">
                        <?php foreach ($sections as $idx => $sec): ?>
                            <div class="col-12">
                                <div class="be-card p-4">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <span class="badge rounded-pill bg-warning text-dark fw-bold"><?= $idx + 1 ?></span>
                                        <h3 class="h5 mb-0"><?= e($sec['title'] ?? '') ?></h3>
                                    </div>
                                    <p class="text-muted mb-0"><?= e($sec['body'] ?? '') ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-5">
                <div class="be-card p-4 sticky-top" style="top: 90px;">
                    <span class="be-eyebrow">Service Enquiry</span>
                    <h2 class="h4 mb-3">Request <?= e($service['name']) ?></h2>
                    <p class="text-muted small mb-4">Share your building details and our Nashik service team will contact you promptly.</p>

                    <?php if ($formResult !== null): ?>
                        <div class="alert <?= $formResult['success'] ? 'alert-success' : 'alert-danger' ?>">
                            <?= e($formResult['message']) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('services/' . $service['slug'])) ?>" data-ajax-enquiry>
                        <?= Csrf::field() ?>
                        <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                        <input type="hidden" name="source_page" value="service:<?= e($service['slug']) ?>">

                        <div class="be-form-alert d-none mb-3"></div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Mobile Number *</label>
                            <input type="tel" name="mobile" class="form-control" required placeholder="+91">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Address *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">City *</label>
                                <input type="text" name="city" class="form-control" value="Nashik" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">No. of Floors</label>
                                <input type="text" name="number_of_floors" class="form-control" placeholder="e.g. G+4">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Elevator Type (Optional)</label>
                            <select name="product_id" class="form-select">
                                <option value="">Select Elevator Type</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Requirement Details *</label>
                            <textarea name="message" rows="3" class="form-control" required placeholder="Tell us about your building or service requirement..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-be-gold w-100">Submit Service Enquiry</button>
                    </form>

                    <?php if (!empty($otherServices)): ?>
                        <hr class="my-4">
                        <div class="small fw-semibold mb-2">Other Services</div>
                        <div class="d-flex flex-column gap-1">
                            <?php foreach ($otherServices as $os): ?>
                                <a href="<?= e(url('services/' . $os['slug'])) ?>" class="small text-decoration-none">
                                    <i class="bi bi-arrow-right text-warning me-1"></i><?= e($os['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
