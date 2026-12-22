<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$category = Validator::cleanString($_GET['category'] ?? '', 120);
$categories = Database::fetchAll(
    'SELECT DISTINCT project_category FROM projects WHERE status = "published" AND project_category IS NOT NULL AND project_category != "" ORDER BY project_category ASC'
);

$sql = 'SELECT * FROM projects WHERE status = "published"';
$params = [];
if ($category !== '') {
    $sql .= ' AND project_category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY created_at DESC';
$projects = Database::fetchAll($sql, $params);

$activeNav = 'projects';
$seoMeta = [
    'title'       => 'Projects Portfolio | Brothers Elevator — Nashik, Maharashtra',
    'description' => 'Explore verified elevator installation projects by Brothers Elevator across residential, commercial, healthcare and industrial sectors.',
    'canonical'   => url('projects'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Projects', 'url' => url('projects')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Projects</li>
            </ol>
        </nav>
        <h1>Project Portfolio</h1>
        <p class="text-light opacity-75 mb-0">Verified elevator installations and engineering deliveries across Nashik and Maharashtra.</p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <?php if (!empty($categories)): ?>
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="<?= e(url('projects')) ?>" class="btn btn-sm <?= $category === '' ? 'btn-be-primary' : 'btn-be-outline' ?>">All Projects</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= e(url('projects')) ?>?category=<?= urlencode($cat['project_category']) ?>"
                       class="btn btn-sm <?= $category === $cat['project_category'] ? 'btn-be-primary' : 'btn-be-outline' ?>">
                        <?= e($cat['project_category']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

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
                                    <span class="badge bg-light text-dark border"><?= e($proj['project_category'] ?: 'Installation') ?></span>
                                    <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($proj['location']) ?></small>
                                </div>
                                <h2 class="h5 mb-1"><?= e($proj['title']) ?></h2>
                                <div class="small text-warning fw-semibold mb-2"><?= e($proj['elevator_type']) ?></div>
                                <p class="text-muted small mb-4 flex-grow-1"><?= e($proj['short_description']) ?></p>
                                <a href="<?= e(url('projects/' . $proj['slug'])) ?>" class="btn btn-sm btn-be-primary align-self-start">View Details</a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="be-card p-5 text-center mx-auto" style="max-width: 720px;">
                <i class="bi bi-building-gear fs-1 text-warning mb-3 d-block"></i>
                <h2 class="h4 mb-2">Project Case Studies Pending Verification</h2>
                <p class="text-muted mb-4">
                    We strictly publish verified project details and real site photographs once client permission is recorded. Please contact our Nashik team to discuss installations relevant to your building type.
                </p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="<?= e(url('products')) ?>" class="btn btn-be-outline">Browse Elevator Types</a>
                    <a href="<?= e(url('request-quote')) ?>" class="btn btn-be-gold">Request a Quote</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
