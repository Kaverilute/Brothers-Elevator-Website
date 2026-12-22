<?php
declare(strict_types=1);

$seoMeta = $seoMeta ?? [];
$schemaScripts = $schemaScripts ?? [Seo::organizationSchema()];
$activeNav = $activeNav ?? '';

$companyName = Settings::get('company_name', 'Brothers Elevator');
$logoPath = Settings::get('company_logo', 'assets/images/logo-brothers-elevator.svg');
$faviconPath = Settings::get('favicon_path', 'assets/images/favicon.svg');
$contactPhone = Settings::get('contact_phone', '+91 8600000000');
$phoneIsDemo = Settings::isDemo('contact_phone');
$publishPhone = Settings::get('publish_phone_publicly', '1') === '1';
$contactEmail = Settings::get('contact_email', 'contact@brotherselevator.com');
$officeAddress = Settings::get('office_address', 'Nashik, Maharashtra, India');

// Load header menu items from DB
$headerMenuItems = Database::fetchAll(
    'SELECT ni.label, ni.url, ni.target
     FROM navigation_items ni
     INNER JOIN navigation_menus nm ON nm.id = ni.menu_id
     WHERE nm.location = "header" AND ni.is_active = 1
     ORDER BY ni.display_order ASC, ni.id ASC'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= Seo::renderHeadTags($seoMeta) ?>

    <link rel="icon" href="<?= e(asset($faviconPath)) ?>">

    <!-- Google Fonts: Montserrat & Inter with system fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 & Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">

    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css?v=6')) ?>">
    <?= Seo::renderJsonLd($schemaScripts) ?>
</head>
<body>

<!-- Top Corporate Utility Bar -->
<div class="be-topbar d-none d-lg-block">
    <div class="container-xxl px-lg-4 d-flex justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
            <span class="be-topbar-address text-truncate" title="<?= e($officeAddress) ?>">
                <i class="bi bi-geo-alt-fill text-warning me-1"></i><?= e($officeAddress) ?>
            </span>
            <a href="mailto:<?= e($contactEmail) ?>" class="text-nowrap flex-shrink-0">
                <i class="bi bi-envelope-fill me-1"></i><?= e($contactEmail) ?>
            </a>
            <?php if ($publishPhone && $contactPhone !== ''): ?>
                <a href="<?= e(Settings::telHref()) ?>" class="text-nowrap flex-shrink-0">
                    <i class="bi bi-telephone-fill me-1"></i><?= e($contactPhone) ?><?= $phoneIsDemo ? ' <span class="badge bg-secondary ms-1">Demo</span>' : '' ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="d-none d-xxl-flex align-items-center flex-shrink-0">
            <span class="text-nowrap"><?= e(Settings::get('tagline', 'Elevating Standards. Moving Lives.')) ?></span>
        </div>
    </div>
</div>

<!-- Sticky Main Navigation -->
<header class="sticky-top">
    <nav class="navbar navbar-expand-xl be-navbar" aria-label="Main Navigation">
        <div class="container-xxl px-3 px-lg-4">
            <a class="navbar-brand d-flex align-items-center flex-shrink-0 me-2" href="<?= e(url('')) ?>">
                <img src="<?= e(asset($logoPath)) ?>" alt="<?= e($companyName) ?> Logo" width="220" height="44">
            </a>

            <button class="navbar-toggler border-0 shadow-none ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#beMainNav" aria-controls="beMainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="beMainNav">
                <ul class="navbar-nav mx-xl-auto mb-2 mb-xl-0 align-items-xl-center">
                    <?php foreach ($headerMenuItems as $item):
                        $itemUrl = $item['url'];
                        $resolvedUrl = preg_match('#^https?://#i', $itemUrl) ? $itemUrl : url($itemUrl);
                        $isActive = ($activeNav === $itemUrl) || ($activeNav === 'home' && $itemUrl === '');
                    ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $isActive ? 'active' : '' ?>"
                               href="<?= e($resolvedUrl) ?>"
                               target="<?= e($item['target'] ?: '_self') ?>">
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="be-nav-actions d-flex flex-wrap flex-xl-nowrap align-items-center gap-2 mt-2 mt-xl-0 pt-3 pt-xl-0 flex-shrink-0">
                    <?php if ($publishPhone && $contactPhone !== ''): ?>
                        <a href="<?= e(Settings::telHref()) ?>" class="btn btn-sm btn-be-outline text-nowrap" title="Call <?= e($companyName) ?>">
                            <i class="bi bi-telephone me-1"></i><span class="d-xl-none d-xxl-inline"><?= e($contactPhone) ?></span><span class="d-none d-xl-inline d-xxl-none">Call</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= e(Settings::whatsappUrl()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success text-nowrap" title="WhatsApp Us">
                        <i class="bi bi-whatsapp me-1"></i>WhatsApp
                    </a>
                    <a href="<?= e(url('request-quote')) ?>" class="btn btn-sm btn-be-gold text-uppercase text-nowrap flex-grow-1 flex-xl-grow-0">
                        Request a Quote
                    </a>
                </div>

                <div class="d-lg-none mt-3 pt-3 border-top small text-muted be-mobile-menu-info">
                    <div class="mb-1"><i class="bi bi-geo-alt-fill text-warning me-1"></i> <?= e($officeAddress) ?></div>
                    <div><a href="mailto:<?= e($contactEmail) ?>" class="text-decoration-none"><i class="bi bi-envelope-fill me-1"></i> <?= e($contactEmail) ?></a></div>
                </div>
            </div>
        </div>
    </nav>
</header>

<main>
