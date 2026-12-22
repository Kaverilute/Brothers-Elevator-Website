<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = Validator::cleanString($_GET['slug'] ?? '', 240);
$post = Database::fetch(
    'SELECT b.*, bc.name AS category_name, bc.slug AS category_slug
     FROM blogs b
     LEFT JOIN blog_categories bc ON bc.id = b.category_id
     WHERE b.slug = ? AND b.status = "published" LIMIT 1',
    [$slug]
);

if (!$post) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$tags = Database::fetchAll(
    'SELECT bt.name, bt.slug
     FROM blog_tags bt
     INNER JOIN blog_tag_relations btr ON btr.tag_id = bt.id
     WHERE btr.blog_id = ?',
    [(int) $post['id']]
);

$related = Database::fetchAll(
    'SELECT title, slug, featured_image, published_at, created_at FROM blogs WHERE status = "published" AND id != ? ORDER BY COALESCE(published_at, created_at) DESC LIMIT 3',
    [(int) $post['id']]
);

$activeNav = 'blog';
$seoMeta = [
    'title'       => $post['seo_title'] ?: ($post['title'] . ' | Brothers Elevator'),
    'description' => $post['meta_description'] ?: ($post['excerpt'] ?? ''),
    'canonical'   => url('blog/' . $post['slug']),
    'og_type'     => 'article',
    'image'       => $post['featured_image'] ?: 'assets/images/og-default.svg',
];

$articleSchema = [
    '@context'      => 'https://schema.org',
    '@type'         => 'Article',
    'headline'      => $post['title'],
    'description'   => $post['excerpt'] ?? '',
    'datePublished' => date('c', strtotime($post['published_at'] ?: $post['created_at'])),
    'dateModified'  => date('c', strtotime($post['updated_at'])),
    'author'        => ['@type' => 'Person', 'name' => $post['author_name']],
    'publisher'     => ['@type' => 'Organization', 'name' => Settings::get('company_name', 'Brothers Elevator')],
    'image'         => asset($post['featured_image'] ?: 'assets/images/og-default.svg'),
];

$schemaScripts = [
    Seo::organizationSchema(),
    $articleSchema,
    Seo::breadcrumbSchema([
        ['label' => 'Home', 'url' => url('')],
        ['label' => 'Blog', 'url' => url('blog')],
        ['label' => $post['title'], 'url' => url('blog/' . $post['slug'])],
    ]),
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="be-page-header">
    <div class="container">
        <nav aria-label="breadcrumb" class="be-breadcrumb mb-2">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('')) ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('blog')) ?>">Blog</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($post['title']) ?></li>
            </ol>
        </nav>
        <h1><?= e($post['title']) ?></h1>
        <div class="small text-light opacity-75">
            <span><i class="bi bi-person me-1"></i><?= e($post['author_name']) ?></span>
            &nbsp;&bull;&nbsp;
            <span><i class="bi bi-calendar3 me-1"></i><?= e(Helpers::formatDate($post['published_at'] ?: $post['created_at'])) ?></span>
            <?php if (!empty($post['category_name'])): ?>
                &nbsp;&bull;&nbsp;<span><?= e($post['category_name']) ?></span>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="be-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8">
                <?php if (!empty($post['featured_image'])): ?>
                    <img src="<?= e(asset($post['featured_image'])) ?>" alt="<?= e($post['title']) ?>" class="img-fluid rounded-3 shadow-sm mb-4 w-100">
                <?php endif; ?>

                <article class="text-secondary fs-6">
                    <?= Validator::sanitizeHtml($post['content'] ?? '') ?>
                </article>

                <?php if (!empty($tags)): ?>
                    <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-2 align-items-center">
                        <span class="small fw-semibold text-dark">Tags:</span>
                        <?php foreach ($tags as $tag): ?>
                            <a href="<?= e(url('blog')) ?>?tag=<?= urlencode($tag['slug']) ?>" class="badge bg-light text-dark border text-decoration-none py-2 px-3">
                                #<?= e($tag['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="be-card p-4 mb-4">
                    <h2 class="h5 mb-2">Planning an Elevator Project?</h2>
                    <p class="text-muted small mb-3">Request a tailored consultation or AMC proposal from our Nashik team.</p>
                    <a href="<?= e(url('request-quote')) ?>" class="btn btn-be-gold w-100">Request a Quote</a>
                </div>

                <?php if (!empty($related)): ?>
                    <div class="be-card p-4">
                        <h3 class="h6 mb-3">Related Articles</h3>
                        <?php foreach ($related as $rel): ?>
                            <div class="mb-3 pb-3 border-bottom">
                                <a href="<?= e(url('blog/' . $rel['slug'])) ?>" class="fw-semibold text-decoration-none d-block small mb-1"><?= e($rel['title']) ?></a>
                                <span class="text-muted" style="font-size:0.78rem;"><?= e(Helpers::formatDate($rel['published_at'] ?: $rel['created_at'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
