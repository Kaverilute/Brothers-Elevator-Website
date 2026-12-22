<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$homePage = Database::fetch('SELECT * FROM pages WHERE slug = "home" LIMIT 1') ?? [];
$homeData = json_decode($homePage['content_json'] ?? '{}', true) ?: [];

$products = Database::fetchAll(
    'SELECT * FROM products WHERE status = "published" ORDER BY display_order ASC, id ASC LIMIT 7'
);
$services = Database::fetchAll(
    'SELECT * FROM services WHERE status = "published" ORDER BY display_order ASC, id ASC LIMIT 3'
);
$industries = Database::fetchAll(
    'SELECT * FROM industries WHERE status = "published" ORDER BY display_order ASC, id ASC LIMIT 8'
);
$projects = Database::fetchAll(
    'SELECT * FROM projects WHERE status = "published" ORDER BY created_at DESC LIMIT 6'
);
$testimonials = Database::fetchAll(
    'SELECT * FROM testimonials WHERE status = "published" ORDER BY display_order ASC, id DESC LIMIT 6'
);
$faqs = Database::fetchAll(
    'SELECT * FROM faqs WHERE status = "published" ORDER BY display_order ASC, id ASC LIMIT 8'
);

$isoVerified = Settings::get('iso_verified', '0') === '1' && Settings::get('iso_standard_name') !== '';
$mapsEmbed = Settings::get('google_maps_embed_url', '');

$activeNav = 'home';
$seoMeta = [
    'title'       => $homePage['seo_title'] ?: Settings::seo('default_meta_title'),
    'description' => $homePage['meta_description'] ?: Settings::seo('default_meta_description'),
    'canonical'   => url(''),
];

$schemas = [Seo::organizationSchema()];
if ($faqSchema = Seo::faqSchema($faqs)) {
    $schemas[] = $faqSchema;
}
$schemaScripts = $schemas;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Section 1: Hero Banner -->
<section class="be-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="be-eyebrow"><?= e(Settings::get('tagline', 'Elevating Standards. Moving Lives.')) ?></span>
                <h1><?= e($homePage['hero_title'] ?? 'Elevating Your World with Safety, Quality & Innovation.') ?></h1>
                <p class="be-hero-sub"><?= e($homePage['hero_subtitle'] ?? 'Reliable Elevator Solutions for Every Building.') ?></p>
                <p class="be-hero-desc mb-4">
                    <?= e($homeData['hero_description'] ?? "From residential spaces to commercial and industrial projects, Brothers Elevator delivers customized elevator solutions designed around your building's needs.") ?>
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(url($homeData['hero_primary_cta_url'] ?? 'products')) ?>" class="btn btn-be-gold btn-lg">
                        <?= e($homeData['hero_primary_cta_text'] ?? 'Explore Our Products') ?> <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a href="<?= e(url($homeData['hero_secondary_cta_url'] ?? 'request-quote')) ?>" class="btn btn-be-outline-light btn-lg">
                        <?= e($homeData['hero_secondary_cta_text'] ?? 'Request a Free Quote') ?>
                    </a>
                </div>

                <div class="be-trust-strip row g-3">
                    <div class="col-6 col-sm-3"><div class="be-trust-item"><i class="bi bi-award-fill"></i><span>10+ Years Experience</span></div></div>
                    <div class="col-6 col-sm-3"><div class="be-trust-item"><i class="bi bi-sliders"></i><span>Customized Solutions</span></div></div>
                    <div class="col-6 col-sm-3"><div class="be-trust-item"><i class="bi bi-tag-fill"></i><span>Affordable Pricing</span></div></div>
                    <div class="col-6 col-sm-3"><div class="be-trust-item"><i class="bi bi-shield-check"></i><span>Quality-Focused</span></div></div>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <img src="<?= e(asset('assets/images/hero-elevator.svg')) ?>"
                     alt="Modern architectural elevator interior by Brothers Elevator"
                     class="img-fluid rounded-4 shadow-lg"
                     width="800" height="560">
            </div>
        </div>
    </div>
</section>

<!-- Section 2: About Us Introduction -->
<section class="be-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <img src="<?= e(asset('assets/images/about-engineering.svg?v=2')) ?>"
                     alt="Elevator Engineering & Shaft Architecture"
                     class="img-fluid rounded-3 shadow-sm"
                     width="640" height="460" loading="lazy">
            </div>
            <div class="col-lg-6">
                <span class="be-eyebrow">About Brothers Elevator</span>
                <h2 class="be-section-title"><?= e($homeData['about_heading'] ?? 'Your Trusted Partner in Vertical Mobility.') ?></h2>
                <?php
                $aboutParagraphs = Helpers::linesToArray($homeData['about_body'] ?? '');
                foreach ($aboutParagraphs as $para):
                ?>
                    <p class="text-secondary mb-3"><?= e($para) ?></p>
                <?php endforeach; ?>
                <div class="mt-4">
                    <a href="<?= e(url('about-us')) ?>" class="btn btn-be-primary">
                        Know More About Us <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 3: Our Products -->
<section class="be-section be-section-light">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 720px;">
            <span class="be-eyebrow">Our Elevator Range</span>
            <h2 class="be-section-title">Elevator Solutions Designed for Every Need.</h2>
            <p class="be-lead">Engineered for residential apartments, private homes, hospitals, hotels, malls and industrial facilities.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($products as $prod): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="be-card h-100 d-flex flex-column">
                        <div class="be-card-img-wrap">
                            <img src="<?= e(asset($prod['main_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>"
                                 alt="<?= e($prod['alt_text'] ?: $prod['name']) ?>"
                                 width="600" height="420" loading="lazy">
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <h3 class="h5 mb-2"><?= e($prod['name']) ?></h3>
                            <p class="text-muted small mb-4 flex-grow-1"><?= e($prod['short_description']) ?></p>
                            <div class="d-flex gap-2">
                                <a href="<?= e(url('products/' . $prod['slug'])) ?>" class="btn btn-sm btn-be-outline flex-fill">View Details</a>
                                <a href="<?= e(url('request-quote')) ?>?product=<?= urlencode($prod['slug']) ?>" class="btn btn-sm btn-be-gold flex-fill">Request Quote</a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-5">
            <a href="<?= e(url('products')) ?>" class="btn btn-be-primary">View All Products</a>
        </div>
    </div>
</section>

<!-- Section 4: Our Services -->
<section class="be-section">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 720px;">
            <span class="be-eyebrow">End-to-End Lifecycle Care</span>
            <h2 class="be-section-title">Complete Elevator Solutions from Installation to Maintenance.</h2>
            <p class="be-lead">Dedicated support across shaft planning, new installation, repair diagnostics and preventive AMC contracts.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($services as $srv): ?>
                <div class="col-lg-4">
                    <div class="be-card h-100 d-flex flex-column">
                        <div class="be-card-img-wrap">
                            <img src="<?= e(asset($srv['main_image'] ?: 'assets/images/services/service-installation.svg')) ?>"
                                 alt="<?= e($srv['name']) ?>"
                                 width="600" height="400" loading="lazy">
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1">
                            <div class="be-feature-icon"><i class="bi <?= e($srv['icon_class'] ?: 'bi-gear') ?>"></i></div>
                            <h3 class="h5 mb-2"><?= e($srv['name']) ?></h3>
                            <p class="text-muted small mb-4 flex-grow-1"><?= e($srv['short_description']) ?></p>
                            <a href="<?= e(url('services/' . $srv['slug'])) ?>" class="btn btn-sm btn-be-primary align-self-start">
                                Explore Service <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section 5: Why Choose Us -->
<section class="be-section be-section-light">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="be-eyebrow">Why Brothers Elevator</span>
            <h2 class="be-section-title">Built on Engineering Discipline &amp; Customer Trust</h2>
        </div>

        <div class="row g-4">
            <?php
            $whyItems = $homeData['why_choose_us'] ?? [];
            foreach ($whyItems as $item):
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="be-card h-100 p-4">
                        <div class="be-feature-icon"><i class="bi <?= e($item['icon'] ?? 'bi-check2-circle') ?>"></i></div>
                        <h3 class="h5 mb-2"><?= e($item['title'] ?? '') ?></h3>
                        <p class="text-muted small mb-0"><?= e($item['desc'] ?? '') ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section 6: Industries We Serve -->
<section class="be-section">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5 gap-3">
            <div>
                <span class="be-eyebrow">Sectors &amp; Applications</span>
                <h2 class="be-section-title mb-0">Industries We Serve</h2>
            </div>
            <a href="<?= e(url('industries')) ?>" class="btn btn-be-outline">Explore All Industries</a>
        </div>

        <div class="row g-4">
            <?php foreach ($industries as $ind): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="be-industry-card d-flex flex-column">
                        <div class="mb-3 rounded overflow-hidden bg-light" style="aspect-ratio: 5/3;">
                            <img src="<?= e(asset($ind['image_path'] ?: 'assets/images/industries/industry-residential.svg')) ?>"
                                 alt="<?= e($ind['name']) ?>" class="w-100 h-100 object-fit-cover" width="500" height="320" loading="lazy">
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi <?= e($ind['icon_class'] ?: 'bi-building') ?> text-warning fs-5"></i>
                            <h3 class="h6 mb-0"><?= e($ind['name']) ?></h3>
                        </div>
                        <p class="text-muted small mb-0 flex-grow-1"><?= e($ind['short_description']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Section 7: Projects -->
<section class="be-section be-section-light">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
            <div>
                <span class="be-eyebrow">Project Portfolio</span>
                <h2 class="be-section-title mb-0">Elevator Installations &amp; Projects</h2>
            </div>
            <a href="<?= e(url('projects')) ?>" class="btn btn-be-outline">View Portfolio</a>
        </div>

        <?php if (!empty($projects)): ?>
            <div class="row g-4">
                <?php foreach ($projects as $proj): ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="be-card h-100 d-flex flex-column">
                            <div class="be-card-img-wrap">
                                <img src="<?= e(asset($proj['featured_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>"
                                     alt="<?= e($proj['title']) ?>" width="600" height="420" loading="lazy">
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-light text-dark border"><?= e($proj['project_category'] ?: 'Project') ?></span>
                                    <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($proj['location']) ?></small>
                                </div>
                                <h3 class="h5 mb-2"><?= e($proj['title']) ?></h3>
                                <p class="small text-warning fw-semibold mb-2"><?= e($proj['elevator_type']) ?></p>
                                <p class="text-muted small mb-3 flex-grow-1"><?= e($proj['short_description']) ?></p>
                                <a href="<?= e(url('projects/' . $proj['slug'])) ?>" class="btn btn-sm btn-be-outline align-self-start">View Project</a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="be-card p-4 p-md-5 text-center">
                <i class="bi bi-building-check fs-1 text-warning mb-3 d-block"></i>
                <h3 class="h5 mb-2">Verified Project Case Studies Coming Soon</h3>
                <p class="text-muted mx-auto mb-4" style="max-width: 620px;">
                    In line with our commitment to factual transparency, we publish project profiles only with verified site photography and client authorization. Contact our Nashik office to request a relevant reference consultation for your building type.
                </p>
                <a href="<?= e(url('contact-us')) ?>" class="btn btn-be-primary">Request Consultation</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Section 8: Certifications / Quality Commitment -->
<section class="be-section">
    <div class="container">
        <div class="be-card p-4 p-lg-5 bg-white">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <?php if ($isoVerified): ?>
                        <span class="be-eyebrow">Certified Quality Management</span>
                        <h2 class="be-section-title"><?= e(Settings::get('iso_standard_name')) ?> Certified</h2>
                        <p class="text-secondary mb-2">
                            Brothers Elevator adheres to verified quality management standards (Certificate No: <strong><?= e(Settings::get('iso_certificate_number')) ?></strong>).
                        </p>
                        <?php if (Settings::get('iso_certificate_file') !== ''): ?>
                            <a href="<?= e(asset(Settings::get('iso_certificate_file'))) ?>" target="_blank" class="btn btn-sm btn-be-outline mt-2">
                                <i class="bi bi-file-earmark-check me-1"></i>View Certificate
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="be-eyebrow">Safety &amp; Engineering Standards</span>
                        <h2 class="be-section-title"><?= e($homeData['quality_heading'] ?? 'Our Commitment to Quality & Safety') ?></h2>
                        <p class="text-secondary mb-0">
                            <?= e($homeData['quality_body'] ?? 'At Brothers Elevator, every installation and maintenance assignment follows disciplined quality checks, careful component selection and safety-conscious engineering.') ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-inline-flex align-items-center gap-3 p-3 rounded-3 bg-light border">
                        <i class="bi bi-shield-check fs-1 text-warning"></i>
                        <div class="text-start">
                            <div class="fw-bold text-dark">Safety-Conscious</div>
                            <div class="small text-muted">Quality &amp; Inspection Focus</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section 9: Testimonials -->
<section class="be-section be-section-light">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="be-eyebrow">Client Trust</span>
            <h2 class="be-section-title">What Our Clients Value</h2>
        </div>

        <?php if (!empty($testimonials)): ?>
            <div class="row g-4">
                <?php foreach ($testimonials as $t): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="be-card h-100 p-4 d-flex flex-column">
                            <div class="text-warning mb-2">
                                <?php for ($i = 0; $i < (int) $t['rating']; $i++): ?>
                                    <i class="bi bi-star-fill"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="text-secondary fst-italic flex-grow-1">"<?= e($t['quote']) ?>"</p>
                            <div class="pt-3 border-top">
                                <div class="fw-bold text-dark"><?= e($t['client_name']) ?></div>
                                <div class="small text-muted">
                                    <?= e($t['company_name'] ? $t['company_name'] . ' • ' : '') ?><?= e($t['location']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="be-card p-4 text-center mx-auto" style="max-width: 760px;">
                <p class="text-secondary mb-3">
                    We publish verified client feedback only after formal customer confirmation. Speak with our team to discuss residential, commercial or hospital elevator installations suited to your requirements.
                </p>
                <a href="<?= e(url('request-quote')) ?>" class="btn btn-sm btn-be-primary">Request Project Reference &amp; Quote</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Section 10: FAQ -->
<?php if (!empty($faqs)): ?>
<section class="be-section">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width: 680px;">
            <span class="be-eyebrow">Frequently Asked Questions</span>
            <h2 class="be-section-title">Answers to Common Elevator Questions</h2>
        </div>

        <div class="accordion be-accordion mx-auto" id="beHomeFaq" style="max-width: 860px;">
            <?php foreach ($faqs as $idx => $faq): ?>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?>" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faqItem<?= (int) $faq['id'] ?>">
                            <?= e($faq['question']) ?>
                        </button>
                    </h3>
                    <div id="faqItem<?= (int) $faq['id'] ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#beHomeFaq">
                        <div class="accordion-body text-secondary">
                            <?= e($faq['answer']) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Section 11: Final CTA -->
<section class="be-section be-section-navy text-center">
    <div class="container">
        <div class="mx-auto" style="max-width: 720px;">
            <span class="be-eyebrow">Start Your Project</span>
            <h2 class="be-section-title"><?= e($homeData['final_cta_heading'] ?? 'Looking for the Perfect Elevator for Your Building?') ?></h2>
            <p class="mb-4 text-light opacity-75">
                <?= e($homeData['final_cta_body'] ?? 'Let our team help you find the right elevator solution for your project.') ?>
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= e(url('contact-us')) ?>" class="btn btn-be-outline-light btn-lg">Contact Us</a>
                <a href="<?= e(url('request-quote')) ?>" class="btn btn-be-gold btn-lg">Request a Quote</a>
            </div>
        </div>
    </div>
</section>

<!-- Section 12: Contact Information -->
<section class="be-section be-section-light">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-5">
                <div class="be-card p-4 h-100">
                    <span class="be-eyebrow">Get in Touch</span>
                    <h2 class="h4 mb-3">Contact Brothers Elevator</h2>
                    <p class="text-muted small mb-4">Serving <?= e(Settings::get('service_locations', 'Nashik and Maharashtra')) ?>.</p>

                    <div class="d-flex gap-3 mb-3">
                        <i class="bi bi-geo-alt-fill text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Location</div>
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
                        <i class="bi bi-whatsapp text-success fs-5"></i>
                        <div>
                            <div class="fw-semibold">WhatsApp</div>
                            <a href="<?= e(Settings::whatsappUrl()) ?>" target="_blank" rel="noopener noreferrer" class="small">Message on WhatsApp</a>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <i class="bi bi-clock-fill text-warning fs-5"></i>
                        <div>
                            <div class="fw-semibold">Business Hours</div>
                            <div class="text-muted small"><?= e(Settings::get('business_hours', 'Monday - Saturday: 9:30 AM - 6:30 PM')) ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="be-card h-100 overflow-hidden">
                    <?php if ($mapsEmbed !== ''): ?>
                        <iframe src="<?= e($mapsEmbed) ?>" width="100%" height="100%" style="min-height: 320px; border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Brothers Elevator Location Map"></iframe>
                    <?php else: ?>
                        <div class="p-4 p-md-5 d-flex flex-column justify-content-center align-items-center text-center h-100 bg-white">
                            <i class="bi bi-geo-alt fs-1 text-warning mb-3"></i>
                            <h3 class="h5 mb-2">Serving Nashik &amp; Maharashtra</h3>
                            <p class="text-muted small mb-3" style="max-width: 440px;">
                                Based in Nashik, Maharashtra, India. Our technical team conducts on-site elevator assessments across Nashik and Maharashtra.
                            </p>
                            <a href="<?= e(url('contact-us')) ?>" class="btn btn-sm btn-be-primary">Schedule a Site Visit</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
