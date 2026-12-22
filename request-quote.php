<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/enquiry_handler.php';

$formResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formResult = EnquiryHandler::processSubmission('quote', true);
}
$keepOld = ($formResult !== null && empty($formResult['success']));
$old = static fn(string $key, string $default = ''): string => $keepOld ? (string) ($_POST[$key] ?? $default) : $default;

$products = Database::fetchAll('SELECT id, name, slug FROM products WHERE status = "published" ORDER BY display_order ASC');
$services = Database::fetchAll('SELECT id, name, slug FROM services WHERE status = "published" ORDER BY display_order ASC');

$preProductSlug = Validator::cleanString($_GET['product'] ?? '', 180);
$preBuilding = Validator::cleanString($_GET['building'] ?? '', 100);
$preProductId = 0;
foreach ($products as $p) {
    if ($p['slug'] === $preProductSlug || (string) $p['id'] === ($_GET['product_id'] ?? '')) {
        $preProductId = (int) $p['id'];
        break;
    }
}

$activeNav = 'request-quote';
$seoMeta = [
    'title'       => 'Request a Free Quote | Brothers Elevator — Nashik, Maharashtra',
    'description' => 'Request a customized quotation for passenger, home, goods, hospital, capsule or hydraulic elevator installation and AMC in Nashik and Maharashtra.',
    'canonical'   => url('request-quote'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Request a Quote', 'url' => url('request-quote')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Request a Quote</li>
            </ol>
        </nav>
        <h1>Request a Customized Elevator Quote</h1>
        <p class="text-light opacity-75 mb-0">Tell us about your building specifications to receive an accurate, site-aligned quotation.</p>
    </div>
</section>

<section class="be-section be-section-light">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-8">
                <div class="be-card p-4 p-lg-5">
                    <?php if ($formResult !== null): ?>
                        <div id="quoteFormAlert" role="alert" class="alert <?= $formResult['success'] ? 'alert-success' : 'alert-danger' ?> p-4">
                            <h2 class="h5 mb-1"><?= $formResult['success'] ? 'Quotation Request Submitted' : 'Please Check Your Submission' ?></h2>
                            <p class="mb-0"><?= e($formResult['message']) ?></p>
                        </div>
                        <script>
                        document.getElementById('quoteFormAlert')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        </script>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('request-quote')) ?>" enctype="multipart/form-data">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="source_page" value="request-quote">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required maxlength="140" value="<?= e($old('full_name')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Mobile Number *</label>
                                <input type="tel" name="mobile" class="form-control" required maxlength="30" placeholder="+91" value="<?= e($old('mobile')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Email Address *</label>
                                <input type="email" name="email" class="form-control" required maxlength="150" value="<?= e($old('email')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">City *</label>
                                <input type="text" name="city" class="form-control" value="<?= e($old('city', 'Nashik')) ?>" required maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Building Type *</label>
                                <select name="building_type" class="form-select" required>
                                    <option value="">Select Building Type</option>
                                    <?php
                                    $bTypes = ['Residential Buildings', 'Commercial Buildings', 'Builders & Developers', 'Hospitals', 'Factories & Industries', 'Government Projects', 'Individual Homeowners', 'Hotels & Malls'];
                                    $selectedBuilding = $keepOld ? $old('building_type') : $preBuilding;
                                    foreach ($bTypes as $bt):
                                    ?>
                                        <option value="<?= e($bt) ?>" <?= $selectedBuilding === $bt ? 'selected' : '' ?>><?= e($bt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Elevator Category *</label>
                                <select name="product_id" class="form-select" required>
                                    <option value="">Select Elevator Category</option>
                                    <?php $selectedProductId = $keepOld ? (int) $old('product_id', '0') : $preProductId; ?>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>" <?= $selectedProductId === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Number of Floors *</label>
                                <input type="text" name="number_of_floors" class="form-control" required placeholder="e.g. G+5" maxlength="40" value="<?= e($old('number_of_floors')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Requirement Type *</label>
                                <select name="requirement_type" class="form-select" required>
                                    <?php $selectedReq = $old('requirement_type', 'New Installation'); ?>
                                    <option value="New Installation" <?= $selectedReq === 'New Installation' ? 'selected' : '' ?>>New Installation</option>
                                    <option value="Replacement / Modernization" <?= $selectedReq === 'Replacement / Modernization' ? 'selected' : '' ?>>Replacement / Modernization</option>
                                    <option value="Maintenance / AMC" <?= $selectedReq === 'Maintenance / AMC' ? 'selected' : '' ?>>Maintenance / AMC</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Project Description &amp; Shaft Details *</label>
                                <textarea name="message" rows="4" class="form-control" required minlength="5" maxlength="3000" placeholder="Describe passenger capacity needs, shaft readiness, timeline or site address area in Maharashtra..."><?= e($old('message')) ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold small">Optional Architectural Drawing / Document (PDF, JPG, PNG — Max 10 MB)</label>
                                <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="consent" value="1" id="quoteConsent" required <?= $keepOld && !empty($_POST['consent']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small text-muted" for="quoteConsent">
                                        I authorize Brothers Elevator to contact me by phone, WhatsApp or email regarding this quotation request, in accordance with the <a href="<?= e(url('privacy-policy')) ?>" target="_blank">Privacy Policy</a>.
                                    </label>
                                </div>
                            </div>
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-be-gold btn-lg w-100">Submit Quotation Request</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="be-card p-4 mb-4 bg-white">
                    <span class="be-eyebrow">What Happens Next</span>
                    <h2 class="h5 mb-3">Our Quotation Process</h2>
                    <ol class="ps-3 small text-secondary mb-0">
                        <li class="mb-2"><strong>Instant Reference ID:</strong> Your request is logged with a unique tracking reference.</li>
                        <li class="mb-2"><strong>Technical Review:</strong> Our team evaluates floor count, shaft feasibility and application needs.</li>
                        <li class="mb-2"><strong>Site Assessment:</strong> If needed, we schedule an on-site measurement in Nashik or Maharashtra.</li>
                        <li><strong>Clear Proposal:</strong> You receive a transparent, itemized quotation tailored to your building.</li>
                    </ol>
                </div>

                <div class="be-card p-4 bg-white">
                    <h3 class="h6 mb-2">Prefer Direct Assistance?</h3>
                    <p class="small text-muted mb-3">Connect quickly via WhatsApp or email.</p>
                    <a href="<?= e(Settings::whatsappUrl('Hello Brothers Elevator, I would like to request an elevator quotation.')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm w-100 mb-2">
                        <i class="bi bi-whatsapp me-1"></i> WhatsApp Now
                    </a>
                    <a href="mailto:<?= e(Settings::get('contact_email')) ?>" class="btn btn-be-outline btn-sm w-100 text-break">
                        <i class="bi bi-envelope me-1"></i> <?= e(Settings::get('contact_email')) ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
