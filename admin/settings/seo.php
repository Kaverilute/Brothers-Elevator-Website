<?php
declare(strict_types=1);

$adminPageTitle = 'SEO Settings';
$activeAdminNav = 'seo';
$requiredPermission = 'manage_seo';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    Settings::setSeo('default_meta_title', Validator::cleanString($_POST['default_meta_title'] ?? '', 180));
    Settings::setSeo('default_meta_description', Validator::cleanString($_POST['default_meta_description'] ?? '', 320));
    Settings::setSeo('google_analytics_id', Validator::cleanString($_POST['google_analytics_id'] ?? '', 60));
    Settings::setSeo('google_search_console_code', Validator::cleanString($_POST['google_search_console_code'] ?? '', 120));
    Settings::setSeo('robots_index', !empty($_POST['robots_index']) ? '1' : '0');
    Settings::setSeo('sitemap_enabled', !empty($_POST['sitemap_enabled']) ? '1' : '0');
    Settings::setSeo('enable_faq_schema', !empty($_POST['enable_faq_schema']) ? '1' : '0');
    Settings::setSeo('enable_local_business_schema', !empty($_POST['enable_local_business_schema']) ? '1' : '0');

    Auth::logActivity(Auth::id(), 'seo_settings_updated', 'seo_settings', null, 'Updated SEO settings');
    Helpers::setFlash('success', 'SEO settings updated.');
    Helpers::redirect(admin_url('settings/seo.php'));
}
?>
<form method="post" class="be-admin-card card p-4" style="max-width: 720px;">
    <?= Csrf::field() ?>
    <div class="mb-3"><label class="form-label small fw-semibold">Default Meta Title</label><input type="text" name="default_meta_title" class="form-control" value="<?= e(Settings::seo('default_meta_title')) ?>"></div>
    <div class="mb-3"><label class="form-label small fw-semibold">Default Meta Description</label><textarea name="default_meta_description" rows="3" class="form-control"><?= e(Settings::seo('default_meta_description')) ?></textarea></div>
    <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label small fw-semibold">Google Analytics ID (GA4)</label><input type="text" name="google_analytics_id" class="form-control" value="<?= e(Settings::seo('google_analytics_id')) ?>" placeholder="G-XXXXXXXXXX"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Google Search Console Code</label><input type="text" name="google_search_console_code" class="form-control" value="<?= e(Settings::seo('google_search_console_code')) ?>"></div>
    </div>
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="robots_index" value="1" id="rIdx" <?= Settings::seo('robots_index', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="rIdx">Allow Search Engine Indexing (robots.txt &amp; meta robots)</label></div>
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="sitemap_enabled" value="1" id="sMap" <?= Settings::seo('sitemap_enabled', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="sMap">Enable Dynamic XML Sitemap (<code>/sitemap.xml</code>)</label></div>
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="enable_faq_schema" value="1" id="fSch" <?= Settings::seo('enable_faq_schema', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="fSch">Enable FAQPage Schema.org JSON-LD</label></div>
    <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="enable_local_business_schema" value="1" id="lbSch" <?= Settings::seo('enable_local_business_schema', '0') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="lbSch">Enable LocalBusiness Schema (Only when verified street address &amp; phone are entered)</label></div>
    <button type="submit" class="btn btn-primary" style="background:#142D46;">Save SEO Settings</button>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
