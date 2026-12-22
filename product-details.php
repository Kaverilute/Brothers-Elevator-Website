<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = Validator::cleanString($_GET['slug'] ?? '', 180);
$product = Database::fetch(
    'SELECT p.*, pc.name AS category_name
     FROM products p
     LEFT JOIN product_categories pc ON pc.id = p.category_id
     WHERE p.slug = ? AND p.status = "published" LIMIT 1',
    [$slug]
);

if (!$product) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$specs = Database::fetch('SELECT * FROM product_specifications WHERE product_id = ? LIMIT 1', [(int) $product['id']]) ?? [];
$galleryImages = Database::fetchAll('SELECT * FROM product_images WHERE product_id = ? ORDER BY display_order ASC, id ASC', [(int) $product['id']]);
$features = Helpers::linesToArray($product['key_features']);
$benefits = Helpers::linesToArray($product['benefits']);
$applications = Helpers::linesToArray($product['applications']);
$productFaqs = json_decode($product['faqs_json'] ?? '[]', true) ?: [];
$relatedProducts = Database::fetchAll('SELECT id, name, slug, main_image, short_description FROM products WHERE status = "published" AND id != ? ORDER BY display_order ASC LIMIT 3', [(int) $product['id']]);

$activeNav = 'products';
$seoMeta = [
    'title'       => $product['seo_title'] ?: ($product['name'] . ' | Brothers Elevator'),
    'description' => $product['meta_description'] ?: $product['short_description'],
    'canonical'   => url('products/' . $product['slug']),
    'image'       => $product['main_image'] ?: 'assets/images/og-default.svg',
];

$productSchema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $product['name'],
    'description' => $product['short_description'],
    'image'       => asset($product['main_image'] ?: 'assets/images/products/passenger-elevator.svg'),
    'brand'       => [
        '@type' => 'Brand',
        'name'  => Settings::get('company_name', 'Brothers Elevator'),
    ],
];

$schemas = [
    Seo::organizationSchema(),
    $productSchema,
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Products', 'url' => url('products')],
        ['label' => $product['name'], 'url' => url('products/' . $product['slug'])],
    ]),
];
$schemaScripts = $schemas;

require_once __DIR__ . '/includes/header.php';

$specVal = static function (?string $val): string {
    $v = trim((string) $val);
    return $v !== '' ? $v : 'Contact us for specifications';
};
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('products')) ?>">Products</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
            </ol>
        </nav>
        <h1><?= e($product['name']) ?></h1>
        <p class="text-light opacity-75 mb-0"><?= e($product['short_description']) ?></p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-6">
                <div class="be-card p-3">
                    <a href="<?= e(asset($product['main_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>"
                       data-lightbox-src="<?= e(asset($product['main_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>"
                       data-lightbox-title="<?= e($product['name']) ?>">
                        <img src="<?= e(asset($product['main_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>"
                             alt="<?= e($product['alt_text'] ?: $product['name']) ?>"
                             class="img-fluid rounded w-100" width="600" height="420">
                    </a>
                </div>

                <?php if (!empty($galleryImages)): ?>
                    <div class="row g-2 mt-2">
                        <?php foreach ($galleryImages as $gImg): ?>
                            <div class="col-4">
                                <a href="<?= e(asset($gImg['image_path'])) ?>"
                                   class="d-block border rounded overflow-hidden"
                                   data-lightbox-src="<?= e(asset($gImg['image_path'])) ?>"
                                   data-lightbox-title="<?= e($gImg['caption'] ?: $product['name']) ?>">
                                    <img src="<?= e(asset($gImg['image_path'])) ?>" alt="<?= e($gImg['alt_text'] ?: $product['name']) ?>" class="img-fluid w-100" style="aspect-ratio:4/3; object-fit:cover;">
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-6">
                <?php if (!empty($product['category_name'])): ?>
                    <span class="be-eyebrow"><?= e($product['category_name']) ?></span>
                <?php endif; ?>
                <h2 class="h3 mb-3">Product Overview</h2>
                <div class="text-secondary mb-4">
                    <?= Validator::sanitizeHtml($product['full_description'] ?: '<p>' . e($product['short_description']) . '</p>') ?>
                </div>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?= e(url('request-quote')) ?>?product=<?= urlencode($product['slug']) ?>" class="btn btn-be-gold btn-lg">
                        <i class="bi bi-file-earmark-text me-1"></i> Request Quote for <?= e($product['name']) ?>
                    </a>
                    <a href="<?= e(Settings::whatsappUrl('Hello Brothers Elevator, I would like a quote and specifications for ' . $product['name'] . '.')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-lg">
                        <i class="bi bi-whatsapp me-1"></i> WhatsApp Enquiry
                    </a>
                </div>

                <?php if (!empty($applications)): ?>
                    <div class="p-3 rounded bg-light border">
                        <h3 class="h6 mb-2">Common Applications</h3>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($applications as $app): ?>
                                <span class="badge bg-white text-dark border py-2 px-3"><?= e($app) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Features & Benefits -->
        <div class="row g-4 mt-4">
            <?php if (!empty($features)): ?>
                <div class="col-md-6">
                    <div class="be-card h-100 p-4">
                        <h3 class="h5 mb-3"><i class="bi bi-check2-square text-warning me-2"></i>Key Features</h3>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($features as $f): ?>
                                <li class="mb-2 d-flex gap-2"><i class="bi bi-check-circle-fill text-warning mt-1"></i><span><?= e($f) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($benefits)): ?>
                <div class="col-md-6">
                    <div class="be-card h-100 p-4">
                        <h3 class="h5 mb-3"><i class="bi bi-stars text-warning me-2"></i>Key Benefits</h3>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($benefits as $b): ?>
                                <li class="mb-2 d-flex gap-2"><i class="bi bi-arrow-right-circle-fill text-navy mt-1"></i><span><?= e($b) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Technical Specifications -->
        <div class="mt-5">
            <h2 class="h4 mb-3">Technical Specifications</h2>
            <p class="text-muted small mb-3">Specifications are configured based on building shaft dimensions and project requirements. Contact our team for a tailored specification sheet.</p>
            <div class="table-responsive be-card">
                <table class="table table-bordered mb-0 be-spec-table">
                    <tbody>
                        <tr><th>Capacity</th><td><?= e($specVal($specs['capacity'] ?? null)) ?></td></tr>
                        <tr><th>Speed</th><td><?= e($specVal($specs['speed'] ?? null)) ?></td></tr>
                        <tr><th>Number of Floors</th><td><?= e($specVal($specs['number_of_floors'] ?? null)) ?></td></tr>
                        <tr><th>Maximum Travel Height</th><td><?= e($specVal($specs['max_travel_height'] ?? null)) ?></td></tr>
                        <tr><th>Cabin Dimensions</th><td><?= e($specVal($specs['cabin_dimensions'] ?? null)) ?></td></tr>
                        <tr><th>Door Type</th><td><?= e($specVal($specs['door_type'] ?? null)) ?></td></tr>
                        <tr><th>Drive System</th><td><?= e($specVal($specs['drive_system'] ?? null)) ?></td></tr>
                        <tr><th>Power Requirements</th><td><?= e($specVal($specs['power_requirements'] ?? null)) ?></td></tr>
                        <tr><th>Available Configurations</th><td><?= e($specVal($specs['available_configurations'] ?? null)) ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Product FAQs -->
        <?php if (!empty($productFaqs)): ?>
            <div class="mt-5">
                <h2 class="h4 mb-3">Product FAQs</h2>
                <div class="accordion be-accordion" id="productFaqAcc">
                    <?php foreach ($productFaqs as $idx => $pf): ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#pfaq<?= $idx ?>">
                                    <?= e($pf['q'] ?? '') ?>
                                </button>
                            </h3>
                            <div id="pfaq<?= $idx ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#productFaqAcc">
                                <div class="accordion-body text-secondary"><?= e($pf['a'] ?? '') ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Related Products -->
        <?php if (!empty($relatedProducts)): ?>
            <div class="mt-5 pt-4 border-top">
                <h2 class="h4 mb-4">Explore Other Elevator Solutions</h2>
                <div class="row g-4">
                    <?php foreach ($relatedProducts as $rp): ?>
                        <div class="col-md-4">
                            <div class="be-card h-100 p-3 d-flex flex-column">
                                <img src="<?= e(asset($rp['main_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>" alt="<?= e($rp['name']) ?>" class="img-fluid rounded mb-3" style="aspect-ratio:10/7; object-fit:cover;">
                                <h3 class="h6 mb-2"><?= e($rp['name']) ?></h3>
                                <p class="text-muted small flex-grow-1"><?= e($rp['short_description']) ?></p>
                                <a href="<?= e(url('products/' . $rp['slug'])) ?>" class="btn btn-sm btn-be-outline align-self-start">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
