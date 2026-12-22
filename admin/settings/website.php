<?php
declare(strict_types=1);

$adminPageTitle = 'Website Settings';
$activeAdminNav = 'website';
$requiredPermission = 'manage_settings';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();

    $phoneIsDemo = !empty($_POST['phone_is_demo']);
    $publishPhone = !empty($_POST['publish_phone_publicly']) ? '1' : '0';
    $isoVerified = !empty($_POST['iso_verified']) ? '1' : '0';

    Settings::set('company_name', Validator::cleanString($_POST['company_name'] ?? 'Brothers Elevator', 160), 'general');
    Settings::set('website_url', rtrim(Validator::cleanString($_POST['website_url'] ?? 'https://brotherselevator.com', 200), '/'), 'general');
    Settings::set('tagline', Validator::cleanString($_POST['tagline'] ?? '', 220), 'general');
    Settings::set('supporting_statement', Validator::cleanString($_POST['supporting_statement'] ?? '', 300), 'general');
    Settings::set('contact_email', Validator::cleanString($_POST['contact_email'] ?? '', 150), 'general');
    Settings::set('contact_phone', Validator::cleanString($_POST['contact_phone'] ?? '', 30), 'general', false, $phoneIsDemo);
    Settings::set('whatsapp_number', preg_replace('/[^0-9]/', '', $_POST['whatsapp_number'] ?? '') ?: '918600000000', 'general', false, $phoneIsDemo);
    Settings::set('publish_phone_publicly', $publishPhone, 'general', false, $phoneIsDemo);
    Settings::set('office_address', Validator::cleanString($_POST['office_address'] ?? '', 300), 'general');
    Settings::set('service_locations', Validator::cleanString($_POST['service_locations'] ?? '', 500), 'general');
    Settings::set('business_hours', Validator::cleanString($_POST['business_hours'] ?? '', 200), 'general');
    Settings::set('google_maps_embed_url', Validator::cleanString($_POST['google_maps_embed_url'] ?? '', 1000), 'general');
    Settings::set('footer_intro', Validator::cleanString($_POST['footer_intro'] ?? '', 600), 'general');

    // Certifications
    Settings::set('iso_verified', $isoVerified, 'certifications');
    Settings::set('iso_standard_name', Validator::cleanString($_POST['iso_standard_name'] ?? '', 120), 'certifications');
    Settings::set('iso_certificate_number', Validator::cleanString($_POST['iso_certificate_number'] ?? '', 120), 'certifications');

    // Social Links
    foreach (['facebook', 'instagram', 'linkedin', 'youtube'] as $soc) {
        $val = Validator::cleanString($_POST['social_' . $soc] ?? '', 300);
        if ($val === '' || filter_var($val, FILTER_VALIDATE_URL)) {
            Settings::set('social_' . $soc, $val, 'social');
        }
    }

    // Logo / Favicon / Certificate Uploads
    $uploadWarnings = [];
    if (!empty($_FILES['company_logo']) && ($_FILES['company_logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = Uploader::uploadImage($_FILES['company_logo'], 'logos', Auth::id(), 'Company Logo');
        if ($up['success']) {
            Settings::set('company_logo', $up['path'], 'branding');
        } else {
            $uploadWarnings[] = 'Header Logo: ' . $up['message'];
        }
    }
    if (!empty($_FILES['company_logo_white']) && ($_FILES['company_logo_white']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = Uploader::uploadImage($_FILES['company_logo_white'], 'logos', Auth::id(), 'Footer White Logo');
        if ($up['success']) {
            Settings::set('company_logo_white', $up['path'], 'branding');
        } else {
            $uploadWarnings[] = 'Footer Logo: ' . $up['message'];
        }
    }
    if (!empty($_FILES['favicon_file']) && ($_FILES['favicon_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = Uploader::uploadImage($_FILES['favicon_file'], 'logos', Auth::id(), 'Favicon');
        if ($up['success']) {
            Settings::set('favicon_path', $up['path'], 'branding');
        } else {
            $uploadWarnings[] = 'Favicon: ' . $up['message'];
        }
    }
    if (!empty($_FILES['iso_certificate_file']) && ($_FILES['iso_certificate_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = Uploader::uploadImage($_FILES['iso_certificate_file'], 'logos', Auth::id(), 'ISO Certificate');
        if ($up['success']) {
            Settings::set('iso_certificate_file', $up['path'], 'certifications');
        } else {
            $uploadWarnings[] = 'ISO Certificate: ' . $up['message'];
        }
    }

    Auth::logActivity(Auth::id(), 'settings_updated', 'website_settings', null, 'Updated website settings');
    if (!empty($uploadWarnings)) {
        Helpers::setFlash('warning', 'Settings saved, but some uploads failed: ' . implode(' | ', $uploadWarnings));
    } else {
        Helpers::setFlash('success', 'Website settings saved successfully.');
    }
    Helpers::redirect(admin_url('settings/website.php'));
}

$phoneIsDemo = Settings::isDemo('contact_phone');
?>
<form method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="be-admin-card card p-4 mb-4">
                <h2 class="h6 mb-3">General &amp; Contact Details</h2>
                <div class="mb-3"><label class="form-label small fw-semibold">Company Name</label><input type="text" name="company_name" class="form-control" value="<?= e(Settings::get('company_name')) ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Website URL</label><input type="url" name="website_url" class="form-control" value="<?= e(Settings::get('website_url')) ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Tagline</label><input type="text" name="tagline" class="form-control" value="<?= e(Settings::get('tagline')) ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Supporting Statement</label><input type="text" name="supporting_statement" class="form-control" value="<?= e(Settings::get('supporting_statement')) ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Public Contact Email</label><input type="email" name="contact_email" class="form-control" value="<?= e(Settings::get('contact_email')) ?>"></div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Phone Number <?= $phoneIsDemo ? '<span class="badge bg-warning text-dark">Demo</span>' : '' ?></label>
                        <input type="text" name="contact_phone" class="form-control" value="<?= e(Settings::get('contact_phone')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">WhatsApp Number (with country code)</label>
                        <input type="text" name="whatsapp_number" class="form-control" value="<?= e(Settings::get('whatsapp_number')) ?>">
                    </div>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="phone_is_demo" value="1" id="pDemo" <?= $phoneIsDemo ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="pDemo">Mark phone number as Demo / Placeholder</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="publish_phone_publicly" value="1" id="pPub" <?= Settings::get('publish_phone_publicly', '1') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="pPub">Show phone number in public header/footer</label>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Office Address</label><input type="text" name="office_address" class="form-control" value="<?= e(Settings::get('office_address')) ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Service Locations</label><input type="text" name="service_locations" class="form-control" value="<?= e(Settings::get('service_locations')) ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Business Hours</label><input type="text" name="business_hours" class="form-control" value="<?= e(Settings::get('business_hours')) ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Google Maps Embed URL (iframe src)</label><input type="url" name="google_maps_embed_url" class="form-control" value="<?= e(Settings::get('google_maps_embed_url')) ?>" placeholder="https://www.google.com/maps/embed?pb=..."></div>
                <div><label class="form-label small fw-semibold">Footer Introduction</label><textarea name="footer_intro" rows="3" class="form-control"><?= e(Settings::get('footer_intro')) ?></textarea></div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="be-admin-card card p-4 mb-4">
                <h2 class="h6 mb-3">Branding (Logos &amp; Favicon)</h2>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Header Logo (Light Background — JPG/PNG/WebP)</label>
                    <input type="file" name="company_logo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                    <div class="d-flex align-items-center gap-2 mt-2 p-2 rounded border bg-light">
                        <img src="<?= e(asset(Settings::get('company_logo', 'assets/images/logo-brothers-elevator.svg'))) ?>" alt="Header Logo Preview" style="height:34px;width:auto;max-width:180px;object-fit:contain;">
                        <span class="small text-muted text-break"><?= e(Settings::get('company_logo')) ?></span>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Footer Logo (Dark Background — JPG/PNG/WebP)</label>
                    <input type="file" name="company_logo_white" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                    <div class="d-flex align-items-center gap-2 mt-2 p-2 rounded border" style="background:#0D1F32;">
                        <img src="<?= e(asset(Settings::get('company_logo_white', 'assets/images/logo-brothers-white.svg'))) ?>" alt="Footer Logo Preview" style="height:34px;width:auto;max-width:180px;object-fit:contain;">
                        <span class="small text-light opacity-75 text-break"><?= e(Settings::get('company_logo_white', 'assets/images/logo-brothers-white.svg')) ?></span>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Favicon (PNG/WebP)</label>
                    <input type="file" name="favicon_file" class="form-control form-control-sm" accept=".png,.webp,.jpg,.jpeg">
                    <div class="d-flex align-items-center gap-2 mt-2 p-2 rounded border bg-light">
                        <img src="<?= e(asset(Settings::get('favicon_path', 'assets/images/favicon.svg'))) ?>" alt="Favicon Preview" style="height:24px;width:24px;object-fit:contain;">
                        <span class="small text-muted text-break"><?= e(Settings::get('favicon_path')) ?></span>
                    </div>
                </div>
            </div>

            <div class="be-admin-card card p-4 mb-4">
                <h2 class="h6 mb-3">ISO Certification Verification</h2>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="iso_verified" value="1" id="isoVer" <?= Settings::get('iso_verified', '0') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="isoVer">ISO Certificate Verified (Only enable when genuine certificate is uploaded)</label>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">ISO Standard Name</label><input type="text" name="iso_standard_name" class="form-control form-control-sm" value="<?= e(Settings::get('iso_standard_name')) ?>" placeholder="e.g. ISO 9001:2015"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Certificate Number</label><input type="text" name="iso_certificate_number" class="form-control form-control-sm" value="<?= e(Settings::get('iso_certificate_number')) ?>"></div>
                <div><label class="form-label small fw-semibold">Upload Certificate Image</label><input type="file" name="iso_certificate_file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
            </div>

            <div class="be-admin-card card p-4 mb-4">
                <h2 class="h6 mb-3">Social Media Links</h2>
                <div class="mb-2"><label class="form-label small fw-semibold">Facebook URL</label><input type="url" name="social_facebook" class="form-control form-control-sm" value="<?= e(Settings::get('social_facebook')) ?>"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Instagram URL</label><input type="url" name="social_instagram" class="form-control form-control-sm" value="<?= e(Settings::get('social_instagram')) ?>"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">LinkedIn URL</label><input type="url" name="social_linkedin" class="form-control form-control-sm" value="<?= e(Settings::get('social_linkedin')) ?>"></div>
                <div><label class="form-label small fw-semibold">YouTube URL</label><input type="url" name="social_youtube" class="form-control form-control-sm" value="<?= e(Settings::get('social_youtube')) ?>"></div>
            </div>

            <button type="submit" class="btn btn-warning text-white fw-semibold w-100 py-2" style="background:#C49A50;">Save All Website Settings</button>
        </div>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
