<?php
declare(strict_types=1);

$navLink = static function (string $key, string $href, string $icon, string $label, ?string $perm = null) use ($activeAdminNav): string {
    if ($perm !== null && !Auth::hasPermission($perm)) {
        return '';
    }
    $active = $activeAdminNav === $key ? 'active' : '';
    return '<a class="nav-link ' . $active . '" href="' . e(admin_url($href)) . '"><i class="bi ' . e($icon) . '"></i><span>' . e($label) . '</span></a>';
};
?>
<div class="be-admin-backdrop" id="beSidebarBackdrop"></div>
<aside class="be-admin-sidebar no-print" id="beAdminSidebar">
    <div class="be-admin-brand d-flex justify-content-between align-items-start">
        <div>
            <a href="<?= e(admin_url('dashboard.php')) ?>" class="text-decoration-none d-block">
                <img src="<?= e(asset(Settings::get('company_logo_white', 'assets/images/logo-brothers-white.svg'))) ?>" alt="Brothers Elevator" style="height: 36px;">
            </a>
            <div class="small text-warning mt-1" style="font-size: 0.72rem;">Admin Management System</div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-light d-lg-none border-0" id="beSidebarClose" aria-label="Close Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="be-admin-nav">
        <?= $navLink('dashboard', 'dashboard.php', 'bi-speedometer2', 'Dashboard', 'view_dashboard') ?>
        <?= $navLink('enquiries', 'enquiries/index.php', 'bi-inbox', 'Enquiries & Leads', 'manage_enquiries') ?>

        <div class="nav-section">Catalog &amp; Solutions</div>
        <?= $navLink('products', 'products/index.php', 'bi-box-seam', 'Products', 'manage_products') ?>
        <?= $navLink('categories', 'categories/index.php', 'bi-tags', 'Categories', 'manage_categories') ?>
        <?= $navLink('services', 'services/index.php', 'bi-tools', 'Services', 'manage_services') ?>
        <?= $navLink('industries', 'industries/index.php', 'bi-buildings', 'Industries', 'manage_industries') ?>

        <div class="nav-section">Portfolio &amp; Content</div>
        <?= $navLink('projects', 'projects/index.php', 'bi-briefcase', 'Projects', 'manage_projects') ?>
        <?= $navLink('gallery', 'gallery/index.php', 'bi-images', 'Gallery', 'manage_gallery') ?>
        <?= $navLink('blogs', 'blogs/index.php', 'bi-journal-richtext', 'Blog', 'manage_blogs') ?>
        <?= $navLink('testimonials', 'testimonials/index.php', 'bi-chat-quote', 'Testimonials', 'manage_testimonials') ?>
        <?= $navLink('faqs', 'faqs/index.php', 'bi-question-circle', 'FAQs', 'manage_faqs') ?>
        <?= $navLink('pages', 'pages/index.php', 'bi-file-earmark-text', 'Pages (CMS)', 'manage_pages') ?>
        <?= $navLink('media', 'media/index.php', 'bi-folder2-open', 'Media Library', 'manage_media') ?>
        <?= $navLink('navigation', 'navigation/index.php', 'bi-list-nested', 'Navigation Menu', 'manage_navigation') ?>

        <div class="nav-section">Configuration &amp; Security</div>
        <?= $navLink('seo', 'settings/seo.php', 'bi-graph-up-arrow', 'SEO Settings', 'manage_seo') ?>
        <?= $navLink('website', 'settings/website.php', 'bi-sliders', 'Website Settings', 'manage_settings') ?>
        <?= $navLink('email', 'settings/email.php', 'bi-envelope-at', 'Email Settings', 'manage_settings') ?>
        <?= $navLink('users', 'users/index.php', 'bi-people', 'Admin Users', 'manage_users') ?>
        <?= $navLink('logs', 'logs/index.php', 'bi-shield-check', 'Activity Logs', 'view_logs') ?>
        <?= $navLink('backup', 'backup/index.php', 'bi-database-down', 'Backup / Export', 'manage_backups') ?>

        <div class="nav-section">Account</div>
        <?= $navLink('password', 'change-password.php', 'bi-key', 'Change Password') ?>
        <form method="post" action="<?= e(admin_url('logout.php')) ?>" class="mt-1">
            <?= Csrf::field() ?>
            <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start text-danger">
                <i class="bi bi-box-arrow-right"></i><span>Logout</span>
            </button>
        </form>
    </nav>
</aside>
