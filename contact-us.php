<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/enquiry_handler.php';

$formResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formResult = EnquiryHandler::processSubmission('contact', false);
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($formResult);
        exit;
    }
}

$products = Database::fetchAll('SELECT id, name, slug FROM products WHERE status = "published" ORDER BY display_order ASC');
$services = Database::fetchAll('SELECT id, name, slug FROM services WHERE status = "published" ORDER BY display_order ASC');

$preServiceSlug = Validator::cleanString($_GET['service'] ?? '', 180);
$preServiceId = 0;
foreach ($services as $s) {
    if ($s['slug'] === $preServiceSlug) {
        $preServiceId = (int) $s['id'];
        break;
    }
}

$mapsEmbed = Settings::get('google_maps_embed_url', '');
$activeNav = 'contact-us';
$seoMeta = [
    'title'       => 'Contact Us | Brothers Elevator — Nashik, Maharashtra',
    'description' => 'Contact Brothers Elevator in Nashik, Maharashtra for passenger, home, goods, hospital and hydraulic elevator enquiries, repairs and AMC.',
    'canonical'   => url('contact-us'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Contact Us', 'url' => url('contact-us')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Contact Us</li>
            </ol>
        </nav>
        <h1>Contact Us</h1>
        <p class="text-light opacity-75 mb-0">Connect with our Nashik elevator specialists for site visits, product guidance or service support.</p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-5">
                <div class="be-card p-4 mb-4">
                    <span class="be-eyebrow">Reach Us Directly</span>
                    <h2 class="h4 mb-4"><?= e(Settings::get('company_name', 'Brothers Elevator')) ?></h2>

                    <div class="d-flex gap-3 mb-3">
                        <i class="bi bi-geo-alt-fill text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Office Location</div>
                            <div class="text-muted small"><?= e(Settings::get('office_address', 'Nashik, Maharashtra, India')) ?></div>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <i class="bi bi-envelope-fill text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Email</div>
                            <a href="mailto:<?= e(Settings::get('contact_email')) ?>" class="small"><?= e(Settings::get('contact_email')) ?></a>
                        </div>
                    </div>

                    <?php if (Settings::get('publish_phone_publicly', '1') === '1' && Settings::get('contact_phone') !== ''): ?>
                    <div class="d-flex gap-3 mb-3">
                        <i class="bi bi-telephone-fill text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Phone</div>
                            <a href="<?= e(Settings::telHref()) ?>" class="small"><?= e(Settings::get('contact_phone')) ?></a>
                            <?php if (Settings::isDemo('contact_phone')): ?>
                                <span class="badge bg-secondary ms-1">Demo Number</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex gap-3 mb-3">
                        <i class="bi bi-clock-fill text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Business Hours</div>
                            <div class="text-muted small"><?= e(Settings::get('business_hours')) ?></div>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-4">
                        <i class="bi bi-map-fill text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Service Locations</div>
                            <div class="text-muted small"><?= e(Settings::get('service_locations')) ?></div>
                        </div>
                    </div>

                    <a href="<?= e(Settings::whatsappUrl()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success w-100">
                        <i class="bi bi-whatsapp me-2"></i>Chat on WhatsApp
                    </a>
                </div>

                <?php if ($mapsEmbed !== ''): ?>
                    <div class="be-card overflow-hidden">
                        <iframe src="<?= e($mapsEmbed) ?>" width="100%" height="260" style="border:0;" allowfullscreen="" loading="lazy" title="Brothers Elevator Map"></iframe>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-7">
                <div class="be-card p-4 p-lg-5">
                    <span class="be-eyebrow">Send an Enquiry</span>
                    <h2 class="h3 mb-2">How Can We Help Your Project?</h2>
                    <p class="text-muted small mb-4">All fields marked with * are required.</p>

                    <?php if ($formResult !== null): ?>
                        <div class="alert <?= $formResult['success'] ? 'alert-success' : 'alert-danger' ?>">
                            <?= e($formResult['message']) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('contact-us')) ?>" data-ajax-enquiry>
                        <?= Csrf::field() ?>
                        <input type="hidden" name="source_page" value="contact-us">
                        <div class="be-form-alert d-none mb-3"></div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required maxlength="140">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Mobile Number *</label>
                                <input type="tel" name="mobile" class="form-control" required maxlength="30" placeholder="+91">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Email Address *</label>
                                <input type="email" name="email" class="form-control" required maxlength="150">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Company / Society Name</label>
                                <input type="text" name="company_name" class="form-control" maxlength="160">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">City *</label>
                                <input type="text" name="city" class="form-control" value="Nashik" required maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Building Type</label>
                                <select name="building_type" class="form-select">
                                    <option value="">Select Building Type</option>
                                    <option value="Residential Building">Residential Building</option>
                                    <option value="Independent Bungalow / Villa">Independent Bungalow / Villa</option>
                                    <option value="Commercial Complex">Commercial Complex</option>
                                    <option value="Hospital / Clinic">Hospital / Clinic</option>
                                    <option value="Factory / Warehouse">Factory / Warehouse</option>
                                    <option value="Hotel / Mall">Hotel / Mall</option>
                                    <option value="Government / Institutional">Government / Institutional</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Product Required</label>
                                <select name="product_id" class="form-select">
                                    <option value="">Select Elevator Category</option>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Service Required</label>
                                <select name="service_id" class="form-select">
                                    <option value="">Select Service</option>
                                    <?php foreach ($services as $s): ?>
                                        <option value="<?= (int) $s['id'] ?>" <?= $preServiceId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Number of Floors</label>
                                <input type="text" name="number_of_floors" class="form-control" placeholder="e.g. G+4, G+7" maxlength="40">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Message / Project Requirements *</label>
                                <textarea name="message" rows="4" class="form-control" required maxlength="3000" placeholder="Share shaft availability, location or service requirements..."></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-be-gold btn-lg w-100">Submit Enquiry</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
