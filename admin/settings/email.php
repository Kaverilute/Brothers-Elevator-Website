<?php
declare(strict_types=1);

$adminPageTitle = 'Email & SMTP Settings';
$activeAdminNav = 'email';
$requiredPermission = 'manage_settings';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'test_email') {
        $testTo = Validator::cleanString($_POST['test_email'] ?? '', 150);
        if (Validator::isValidEmail($testTo)) {
            $ok = Mailer::send($testTo, 'Brothers Elevator SMTP Test', '<p>This is a test email from the Brothers Elevator admin panel.</p>');
            Helpers::setFlash($ok ? 'success' : 'error', $ok ? "Test email sent to {$testTo}." : 'Email sending failed. Check SMTP settings and storage/logs/mail_errors.log.');
        } else {
            Helpers::setFlash('error', 'Enter a valid email address for the test.');
        }
        Helpers::redirect(admin_url('settings/email.php'));
    }

    Settings::set('enquiry_recipient_email', Validator::cleanString($_POST['enquiry_recipient_email'] ?? '', 150), 'email');
    Settings::set('smtp_enabled', !empty($_POST['smtp_enabled']) ? '1' : '0', 'email');
    Settings::set('smtp_host', Validator::cleanString($_POST['smtp_host'] ?? '', 180), 'email');
    Settings::set('smtp_port', (string) max(1, min(65535, (int) ($_POST['smtp_port'] ?? 587))), 'email');
    Settings::set('smtp_username', Validator::cleanString($_POST['smtp_username'] ?? '', 180), 'email');
    Settings::set('smtp_encryption', in_array($_POST['smtp_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_encryption'] : 'tls', 'email');
    Settings::set('smtp_sender_name', Validator::cleanString($_POST['smtp_sender_name'] ?? 'Brothers Elevator', 120), 'email');
    Settings::set('smtp_sender_email', Validator::cleanString($_POST['smtp_sender_email'] ?? '', 150), 'email');

    // Only update encrypted password if a new password was typed (never expose existing password in plaintext)
    $newPass = (string) ($_POST['smtp_password'] ?? '');
    if ($newPass !== '') {
        Settings::set('smtp_password', $newPass, 'email', true);
    }

    Auth::logActivity(Auth::id(), 'email_settings_updated', 'website_settings', null, 'Updated email/SMTP settings');
    Helpers::setFlash('success', 'Email & SMTP settings saved.');
    Helpers::redirect(admin_url('settings/email.php'));
}

$hasSmtpPass = Settings::get('smtp_password') !== '';
?>
<div class="row g-4">
    <div class="col-lg-7">
        <form method="post" class="be-admin-card card p-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="save">
            <h2 class="h6 mb-3">SMTP &amp; Notification Settings</h2>
            <div class="mb-3"><label class="form-label small fw-semibold">Enquiry Recipient Email</label><input type="email" name="enquiry_recipient_email" class="form-control" value="<?= e(Settings::get('enquiry_recipient_email')) ?>" required></div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="smtp_enabled" value="1" id="smtpEn" <?= Settings::get('smtp_enabled', '0') === '1' ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="smtpEn">Enable Custom SMTP Delivery</label>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-8"><label class="form-label small fw-semibold">SMTP Host</label><input type="text" name="smtp_host" class="form-control" value="<?= e(Settings::get('smtp_host')) ?>" placeholder="smtp.hostinger.com"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">SMTP Port</label><input type="number" name="smtp_port" class="form-control" value="<?= e(Settings::get('smtp_port', '587')) ?>"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">SMTP Username</label><input type="text" name="smtp_username" class="form-control" value="<?= e(Settings::get('smtp_username')) ?>"></div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">SMTP Password (Encrypted at Rest)</label>
                    <input type="password" name="smtp_password" class="form-control" value="" autocomplete="new-password" placeholder="<?= $hasSmtpPass ? '•••••••• (Saved — leave blank to keep)' : 'Enter SMTP password' ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Encryption</label>
                    <select name="smtp_encryption" class="form-select">
                        <option value="tls" <?= Settings::get('smtp_encryption', 'tls') === 'tls' ? 'selected' : '' ?>>TLS (STARTTLS)</option>
                        <option value="ssl" <?= Settings::get('smtp_encryption') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                        <option value="none" <?= Settings::get('smtp_encryption') === 'none' ? 'selected' : '' ?>>None</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Sender Name</label><input type="text" name="smtp_sender_name" class="form-control" value="<?= e(Settings::get('smtp_sender_name', 'Brothers Elevator')) ?>"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Sender Email</label><input type="email" name="smtp_sender_email" class="form-control" value="<?= e(Settings::get('smtp_sender_email')) ?>"></div>
            </div>
            <button type="submit" class="btn btn-primary" style="background:#142D46;">Save Email Settings</button>
        </form>
    </div>

    <div class="col-lg-5">
        <form method="post" class="be-admin-card card p-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="test_email">
            <h2 class="h6 mb-2">Send Test Email</h2>
            <p class="small text-muted mb-3">Verify your SMTP credentials before enabling live customer notifications.</p>
            <div class="mb-3"><label class="form-label small fw-semibold">Recipient Email</label><input type="email" name="test_email" class="form-control" required value="<?= e(Settings::get('enquiry_recipient_email')) ?>"></div>
            <button type="submit" class="btn btn-outline-primary">Send Test Email</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
