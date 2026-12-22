<?php
declare(strict_types=1);

if (!defined('APP_NAME')) {
    require_once __DIR__ . '/includes/bootstrap.php';
}
if (!headers_sent()) {
    http_response_code(404);
}

$seoMeta = [
    'title'  => 'Page Not Found (404) | Brothers Elevator',
    'robots' => 'noindex, nofollow',
];
require_once __DIR__ . '/includes/header.php';
?>
<section class="be-section text-center py-5">
    <div class="container py-4">
        <span class="be-eyebrow">Error 404</span>
        <h1 class="display-4 mb-3">Page Not Found</h1>
        <p class="text-muted mx-auto mb-4" style="max-width: 540px;">
            The page you are looking for may have been moved, renamed or is temporarily unavailable.
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="<?= e(url('')) ?>" class="btn btn-be-primary">Return Home</a>
            <a href="<?= e(url('products')) ?>" class="btn btn-be-outline">Browse Products</a>
            <a href="<?= e(url('contact-us')) ?>" class="btn btn-be-gold">Contact Us</a>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
