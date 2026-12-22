<?php
declare(strict_types=1);

$adminPageTitle = 'Testimonial Editor';
$activeAdminNav = 'testimonials';
$requiredPermission = 'manage_testimonials';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$row = $id > 0 ? Database::fetch('SELECT * FROM testimonials WHERE id = ? LIMIT 1', [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $client = Validator::cleanString($_POST['client_name'] ?? '', 140);
    $company = Validator::cleanString($_POST['company_name'] ?? '', 160);
    $location = Validator::cleanString($_POST['location'] ?? 'Nashik, Maharashtra', 120);
    $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $quote = Validator::cleanString($_POST['quote'] ?? '', 2000);
    $projType = Validator::cleanString($_POST['project_type'] ?? '', 120);
    $isDemo = !empty($_POST['is_demo']) ? 1 : 0;
    $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $order = (int) ($_POST['display_order'] ?? 0);

    if ($client !== '' && $quote !== '') {
        if ($id > 0) {
            Database::execute('UPDATE testimonials SET client_name=?, company_name=?, location=?, rating=?, quote=?, project_type=?, is_demo=?, status=?, display_order=? WHERE id=?',
                [$client, $company, $location, $rating, $quote, $projType, $isDemo, $status, $order, $id]);
        } else {
            Database::insert('INSERT INTO testimonials (client_name, company_name, location, rating, quote, project_type, is_demo, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$client, $company, $location, $rating, $quote, $projType, $isDemo, $status, $order]);
        }
        Helpers::setFlash('success', 'Testimonial saved.');
        Helpers::redirect(admin_url('testimonials/index.php'));
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('testimonials/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back</a></div>
<form method="post" class="be-admin-card card p-4" style="max-width: 680px;">
    <?= Csrf::field() ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label small fw-semibold">Client Name *</label><input type="text" name="client_name" class="form-control" required value="<?= e($row['client_name'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Company / Society</label><input type="text" name="company_name" class="form-control" value="<?= e($row['company_name'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Location</label><input type="text" name="location" class="form-control" value="<?= e($row['location'] ?? 'Nashik, Maharashtra') ?>"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Project Type</label><input type="text" name="project_type" class="form-control" value="<?= e($row['project_type'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label small fw-semibold">Testimonial Quote *</label><textarea name="quote" rows="4" class="form-control" required><?= e($row['quote'] ?? '') ?></textarea></div>
        <div class="col-md-4"><label class="form-label small fw-semibold">Rating (1-5)</label><input type="number" name="rating" min="1" max="5" class="form-control" value="<?= (int) ($row['rating'] ?? 5) ?>"></div>
        <div class="col-md-4"><label class="form-label small fw-semibold">Order</label><input type="number" name="display_order" class="form-control" value="<?= (int) ($row['display_order'] ?? 0) ?>"></div>
        <div class="col-md-4"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="draft" <?= ($row['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option><option value="published" <?= ($row['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option></select></div>
        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_demo" value="1" id="demoT" <?= !isset($row['is_demo']) || !empty($row['is_demo']) ? 'checked' : '' ?>><label class="form-check-label small" for="demoT">Mark as Demo / Unverified</label></div></div>
        <div class="col-12"><button type="submit" class="btn btn-primary" style="background:#142D46;">Save Testimonial</button></div>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
