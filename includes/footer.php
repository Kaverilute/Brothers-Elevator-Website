<?php
declare(strict_types=1);

$companyName = Settings::get('company_name', 'Brothers Elevator');
$logoWhitePath = Settings::get('company_logo_white', 'assets/images/logo-brothers-white.svg');
$footerIntro = Settings::get('footer_intro', 'Brothers Elevator is a Nashik-based elevator manufacturer and supplier with over 10 years of experience.');
$contactEmail = Settings::get('contact_email', 'contact@brotherselevator.com');
$contactPhone = Settings::get('contact_phone', '+91 8600000000');
$phoneIsDemo = Settings::isDemo('contact_phone');
$publishPhone = Settings::get('publish_phone_publicly', '1') === '1';
$officeAddress = Settings::get('office_address', 'Nashik, Maharashtra, India');

$footerQuickLinks = Database::fetchAll(
    'SELECT ni.label, ni.url, ni.target
     FROM navigation_items ni
     INNER JOIN navigation_menus nm ON nm.id = ni.menu_id
     WHERE nm.location = "footer_quick" AND ni.is_active = 1
     ORDER BY ni.display_order ASC, ni.id ASC'
);
$footerProducts = Database::fetchAll('SELECT name, slug FROM products WHERE status = "published" ORDER BY display_order ASC LIMIT 7');
$footerServices = Database::fetchAll('SELECT name, slug FROM services WHERE status = "published" ORDER BY display_order ASC LIMIT 5');

$socials = array_filter([
    'Facebook'  => ['url' => Settings::get('social_facebook'), 'icon' => 'bi-facebook'],
    'Instagram' => ['url' => Settings::get('social_instagram'), 'icon' => 'bi-instagram'],
    'LinkedIn'  => ['url' => Settings::get('social_linkedin'), 'icon' => 'bi-linkedin'],
    'YouTube'   => ['url' => Settings::get('social_youtube'), 'icon' => 'bi-youtube'],
], static fn($s) => !empty($s['url']));
?>
</main>

<footer class="be-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <a href="<?= e(url('')) ?>" class="d-inline-block mb-3">
                    <img src="<?= e(asset($logoWhitePath)) ?>" alt="<?= e($companyName) ?>" class="be-footer-logo" width="220" height="44" loading="lazy">
                </a>
                <p class="mb-3"><?= e($footerIntro) ?></p>
                <p class="small text-warning mb-3 fw-semibold"><?= e(Settings::get('tagline', 'Elevating Standards. Moving Lives.')) ?></p>
                <?php if (!empty($socials)): ?>
                    <div class="d-flex gap-2">
                        <?php foreach ($socials as $name => $item): ?>
                            <a href="<?= e($item['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($name) ?>" class="btn btn-sm btn-outline-light rounded-circle">
                                <i class="bi <?= e($item['icon']) ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-2 col-md-6">
                <h5>Quick Links</h5>
                <ul>
                    <?php foreach ($footerQuickLinks as $item):
                        $href = preg_match('#^https?://#i', $item['url']) ? $item['url'] : url($item['url']);
                    ?>
                        <li><a href="<?= e($href) ?>"><?= e($item['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h5>Our Products</h5>
                <ul>
                    <?php foreach ($footerProducts as $prod): ?>
                        <li><a href="<?= e(url('products/' . $prod['slug'])) ?>"><?= e($prod['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h5>Services & Contact</h5>
                <ul class="mb-3">
                    <?php foreach ($footerServices as $srv): ?>
                        <li><a href="<?= e(url('services/' . $srv['slug'])) ?>"><?= e($srv['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <div class="small">
                    <div class="mb-2"><i class="bi bi-geo-alt text-warning me-2"></i><?= e($officeAddress) ?></div>
                    <div class="mb-2"><i class="bi bi-envelope text-warning me-2"></i><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></div>
                    <?php if ($publishPhone && $contactPhone !== ''): ?>
                        <div class="mb-2">
                            <i class="bi bi-telephone text-warning me-2"></i>
                            <a href="<?= e(Settings::telHref()) ?>"><?= e($contactPhone) ?></a>
                            <?php if ($phoneIsDemo): ?>
                                <span class="badge bg-secondary ms-1">Demo Placeholder</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div><i class="bi bi-whatsapp text-success me-2"></i><a href="<?= e(Settings::whatsappUrl()) ?>" target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a></div>
                </div>
            </div>
        </div>

        <div class="be-footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <div>&copy; <?= date('Y') ?> <?= e($companyName) ?>. All Rights Reserved.</div>
            <div class="d-flex gap-3">
                <a href="<?= e(url('privacy-policy')) ?>">Privacy Policy</a>
                <a href="<?= e(url('terms-and-conditions')) ?>">Terms &amp; Conditions</a>
                <a href="<?= e(url('sitemap.xml')) ?>">Sitemap</a>
            </div>
        </div>
    </div>
</footer>

<!-- Floating WhatsApp Button (Desktop/Tablet) -->
<a href="<?= e(Settings::whatsappUrl()) ?>"
   class="be-whatsapp-float d-none d-md-flex"
   target="_blank"
   rel="noopener noreferrer"
   aria-label="Chat with Brothers Elevator on WhatsApp"
   title="Chat on WhatsApp">
    <i class="bi bi-whatsapp"></i>
</a>

<!-- Mobile Sticky Bottom Action Bar -->
<div class="be-mobile-bar d-flex d-md-none" role="region" aria-label="Quick Contact Actions">
    <?php if ($publishPhone && $contactPhone !== ''): ?>
        <a href="<?= e(Settings::telHref()) ?>" class="btn btn-outline-light flex-fill">
            <i class="bi bi-telephone me-1"></i>Call
        </a>
    <?php endif; ?>
    <a href="<?= e(Settings::whatsappUrl()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success flex-fill">
        <i class="bi bi-whatsapp me-1"></i>WhatsApp
    </a>
    <a href="<?= e(url('request-quote')) ?>" class="btn btn-be-gold flex-fill">
        <i class="bi bi-file-earmark-text me-1"></i>Get Quote
    </a>
</div>

<!-- Shared Image Lightbox Modal -->
<div class="modal fade" id="beLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title text-white" id="beLightboxTitle">Preview</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center bg-light p-3">
                <img id="beLightboxImage" src="" alt="" class="img-fluid rounded" style="max-height:70vh;">
                <p id="beLightboxDesc" class="text-muted small mt-2 mb-0"></p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="<?= e(asset('assets/js/main.js')) ?>"></script>
</body>
</html>
