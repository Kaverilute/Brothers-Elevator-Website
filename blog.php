<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$categorySlug = Validator::cleanString($_GET['category'] ?? '', 120);
$tagSlug = Validator::cleanString($_GET['tag'] ?? '', 120);
$search = Validator::cleanString($_GET['q'] ?? '', 120);
$pageNum = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;

$categories = Database::fetchAll('SELECT * FROM blog_categories ORDER BY name ASC');

$where = ['b.status = "published"'];
$params = [];

if ($categorySlug !== '') {
    $where[] = 'bc.slug = ?';
    $params[] = $categorySlug;
}
if ($tagSlug !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM blog_tag_relations btr INNER JOIN blog_tags bt ON bt.id = btr.tag_id WHERE btr.blog_id = b.id AND bt.slug = ?)';
    $params[] = $tagSlug;
}
if ($search !== '') {
    $where[] = '(b.title LIKE ? OR b.excerpt LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$whereSql = implode(' AND ', $where);
$total = (int) Database::fetchColumn(
    "SELECT COUNT(*) FROM blogs b LEFT JOIN blog_categories bc ON bc.id = b.category_id WHERE {$whereSql}",
    $params
);
$pager = Helpers::paginate($total, $perPage, $pageNum);

$blogs = Database::fetchAll(
    "SELECT b.*, bc.name AS category_name, bc.slug AS category_slug
     FROM blogs b
     LEFT JOIN blog_categories bc ON bc.id = b.category_id
     WHERE {$whereSql}
     ORDER BY b.is_featured DESC, COALESCE(b.published_at, b.created_at) DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}",
    $params
);

$activeNav = 'blog';
$seoMeta = [
    'title'       => 'Elevator Guides & Blog | Brothers Elevator — Nashik, Maharashtra',
    'description' => 'Read educational guides on selecting residential, commercial, hospital and goods elevators, maintenance planning and AMC best practices.',
    'canonical'   => url('blog'),
];
$schemaScripts = [
    Seo::organizationSchema(),
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Blog', 'url' => url('blog')],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Blog</li>
            </ol>
        </nav>
        <h1>Elevator Guides &amp; Resources</h1>
        <p class="text-light opacity-75 mb-0">Practical vertical mobility guidance for builders, architects, societies and property owners.</p>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <?php if (!empty($blogs)): ?>
                    <div class="row g-4">
                        <?php foreach ($blogs as $b): ?>
                            <div class="col-md-6">
                                <article class="be-card h-100 d-flex flex-column">
                                    <div class="be-card-img-wrap">
                                        <img src="<?= e(asset($b['featured_image'] ?: 'assets/images/products/passenger-elevator.svg')) ?>"
                                             alt="<?= e($b['title']) ?>" width="600" height="420" loading="lazy">
                                    </div>
                                    <div class="p-4 d-flex flex-column flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                                            <span class="text-warning fw-semibold"><?= e($b['category_name'] ?: 'Guides') ?></span>
                                            <span><?= e(Helpers::formatDate($b['published_at'] ?: $b['created_at'])) ?></span>
                                        </div>
                                        <h2 class="h5 mb-2">
                                            <a href="<?= e(url('blog/' . $b['slug'])) ?>" class="text-decoration-none"><?= e($b['title']) ?></a>
                                        </h2>
                                        <p class="text-muted small mb-4 flex-grow-1"><?= e($b['excerpt']) ?></p>
                                        <a href="<?= e(url('blog/' . $b['slug'])) ?>" class="btn btn-sm btn-be-outline align-self-start">Read Article</a>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($pager['total_pages'] > 1): ?>
                        <nav class="mt-4" aria-label="Blog pagination">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $pager['total_pages']; $i++): ?>
                                    <li class="page-item <?= $i === $pager['current_page'] ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= e(url('blog')) ?>?page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="be-card p-5 text-center">
                        <i class="bi bi-journal-text fs-1 text-warning mb-3 d-block"></i>
                        <h2 class="h4 mb-2">Engineering Articles Coming Soon</h2>
                        <p class="text-muted mb-4">
                            Our editorial team is reviewing technical buyer guides and maintenance articles to ensure accurate, verified guidance. Have an immediate elevator question?
                        </p>
                        <a href="<?= e(url('contact-us')) ?>" class="btn btn-be-primary">Ask Our Engineering Team</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="be-card p-4 mb-4">
                    <h3 class="h6 mb-3">Search Articles</h3>
                    <form method="get" action="<?= e(url('blog')) ?>" class="d-flex gap-2">
                        <input type="search" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search topics...">
                        <button type="submit" class="btn btn-sm btn-be-primary">Go</button>
                    </form>
                </div>

                <div class="be-card p-4 mb-4">
                    <h3 class="h6 mb-3">Categories</h3>
                    <ul class="list-unstyled mb-0 small">
                        <li class="mb-2"><a href="<?= e(url('blog')) ?>" class="text-decoration-none">All Articles</a></li>
                        <?php foreach ($categories as $cat): ?>
                            <li class="mb-2">
                                <a href="<?= e(url('blog')) ?>?category=<?= urlencode($cat['slug']) ?>" class="text-decoration-none">
                                    <i class="bi bi-chevron-right text-warning me-1"></i><?= e($cat['name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="be-card p-4 bg-light">
                    <h3 class="h6 mb-2">Need Building-Specific Advice?</h3>
                    <p class="text-muted small mb-3">Share your floor count and building application for personalized guidance.</p>
                    <a href="<?= e(url('request-quote')) ?>" class="btn btn-sm btn-be-gold w-100">Request a Quote</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
