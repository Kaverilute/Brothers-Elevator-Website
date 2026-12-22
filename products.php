<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$categorySlug = Validator::cleanString($_GET['category'] ?? '', 120);
$search = Validator::cleanString($_GET['q'] ?? '', 120);

$categories = Database::fetchAll('SELECT * FROM product_categories WHERE status = "active" ORDER BY display_order ASC, id ASC');

$sql = 'SELECT p.*, pc.name AS category_name, pc.slug AS category_slug,
               ps.capacity AS spec_capacity, ps.speed AS spec_speed, ps.number_of_floors AS spec_floors
        FROM products p
        LEFT JOIN product_categories pc ON pc.id = p.category_id
        LEFT JOIN product_specifications ps ON ps.product_id = p.id
        WHERE p.status = "published"';
$params = [];

if ($categorySlug !== '') {
    $sql .= ' AND pc.slug = ?';
    $params[] = $categorySlug;
}
if ($search !== '') {
    $sql .= ' AND (p.name LIKE ? OR p.short_description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$sql .= ' ORDER BY p.display_order ASC, p.id ASC';
$products = Database::fetchAll($sql, $params);

$activeNav = 'products';
$seoMeta = [
    'title'       => 'Elevator Products | Brothers Elevator — Nashik, Maharashtra',
    'description' => 'Explore passenger, home, goods/freight, hospital, capsule, hydraulic and dumbwaiter elevators manufactured and supplied by Brothers Elevator.',
    'canonical'   => url('products'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Products', 'url' => url('products')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Products</li>
            </ol>
        </nav>
        <h1>Our Elevator Products</h1>
        <p class="text-light opacity-75 mb-0">Customized vertical mobility systems for residential, commercial, healthcare and industrial buildings.</p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-3 align-items-center mb-4">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('products')) ?>" class="btn btn-sm <?= $categorySlug === '' ? 'btn-be-primary' : 'btn-be-outline' ?>">All Elevators</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= e(url('products')) ?>?category=<?= urlencode($cat['slug']) ?>"
                           class="btn btn-sm <?= $categorySlug === $cat['slug'] ? 'btn-be-primary' : 'btn-be-outline' ?>">
                            <?= e($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <form method="get" action="<?= e(url('products')) ?>" class="d-flex gap-2">
                    <?php if ($categorySlug !== ''): ?>
                        <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
                    <?php endif; ?>
                    <input type="search" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search elevators...">
                    <button type="submit" class="btn btn-sm btn-be-primary">Search</button>
                </form>
            </div>
        </div>

        <?php if (!empty($products)): ?>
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
                                <?php if (!empty($prod['category_name'])): ?>
                                    <span class="small text-warning fw-semibold mb-1"><?= e($prod['category_name']) ?></span>
                                <?php endif; ?>
                                <h2 class="h5 mb-2"><?= e($prod['name']) ?></h2>
                                <p class="text-muted small mb-3 flex-grow-1"><?= e($prod['short_description']) ?></p>
                                <?php if (!empty($prod['spec_capacity']) || !empty($prod['spec_speed']) || !empty($prod['spec_floors'])): ?>
                                    <ul class="be-mini-specs list-unstyled small mb-3">
                                        <?php if (!empty($prod['spec_capacity'])): ?>
                                            <li><strong>Capacity:</strong> <?= e($prod['spec_capacity']) ?></li>
                                        <?php endif; ?>
                                        <?php if (!empty($prod['spec_speed'])): ?>
                                            <li><strong>Speed:</strong> <?= e($prod['spec_speed']) ?></li>
                                        <?php endif; ?>
                                        <?php if (!empty($prod['spec_floors'])): ?>
                                            <li><strong>Floors:</strong> <?= e($prod['spec_floors']) ?></li>
                                        <?php endif; ?>
                                    </ul>
                                <?php endif; ?>
                                <div class="d-flex gap-2">
                                    <a href="<?= e(url('products/' . $prod['slug'])) ?>" class="btn btn-sm btn-be-outline flex-fill">View Details</a>
                                    <a href="<?= e(url('request-quote')) ?>?product=<?= urlencode($prod['slug']) ?>" class="btn btn-sm btn-be-gold flex-fill">Request Quote</a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="be-card p-5 text-center">
                <h2 class="h5 mb-2">No Products Matched Your Filter</h2>
                <p class="text-muted mb-3">Try clearing your search or viewing all elevator categories.</p>
                <a href="<?= e(url('products')) ?>" class="btn btn-be-primary">Show All Products</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
