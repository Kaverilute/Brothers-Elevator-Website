<?php
declare(strict_types=1);

$adminPageTitle = 'Service Editor';
$activeAdminNav = 'services';
$requiredPermission = 'manage_services';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$service = $id > 0 ? Database::fetch('SELECT * FROM services WHERE id = ? LIMIT 1', [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $name      = Validator::cleanString($_POST['name'] ?? '', 160);
    $slugIn    = Validator::cleanString($_POST['slug'] ?? '', 180);
    $shortDesc = Validator::cleanString($_POST['short_description'] ?? '', 500);
    $overview  = Validator::sanitizeHtml($_POST['overview'] ?? '');
    $iconClass = Validator::cleanString($_POST['icon_class'] ?? 'bi-gear', 80);
    $seoTitle  = Validator::cleanString($_POST['seo_title'] ?? '', 180);
    $metaDesc  = Validator::cleanString($_POST['meta_description'] ?? '', 320);
    $focusKw   = Validator::cleanString($_POST['focus_keyword'] ?? '', 120);
    $status    = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $order     = (int) ($_POST['display_order'] ?? 0);

    $secTitles = $_POST['sec_title'] ?? [];
    $secBodies = $_POST['sec_body'] ?? [];
    $sections = [];
    for ($i = 0; $i < count($secTitles); $i++) {
        $t = Validator::cleanString($secTitles[$i] ?? '', 180);
        $b = Validator::cleanString($secBodies[$i] ?? '', 2000);
        if ($t !== '' && $b !== '') {
            $sections[] = ['title' => $t, 'body' => $b];
        }
    }
    $secJson = json_encode($sections, JSON_UNESCAPED_UNICODE);

    if ($name !== '' && $shortDesc !== '') {
        $slug = Validator::ensureUniqueSlug('services', $slugIn !== '' ? $slugIn : $name, $id > 0 ? $id : null);
        $mainImage = $service['main_image'] ?? 'assets/images/services/service-installation.svg';
        if (!empty($_FILES['main_image']) && ($_FILES['main_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::uploadImage($_FILES['main_image'], 'products', Auth::id(), $name);
            if ($up['success']) {
                $mainImage = $up['path'];
            }
        }

        if ($id > 0) {
            Database::execute(
                'UPDATE services SET name=?, slug=?, short_description=?, overview=?, sections_json=?, main_image=?, icon_class=?, seo_title=?, meta_description=?, focus_keyword=?, status=?, display_order=? WHERE id=?',
                [$name, $slug, $shortDesc, $overview, $secJson, $mainImage, $iconClass, $seoTitle, $metaDesc, $focusKw, $status, $order, $id]
            );
            $srvId = $id;
        } else {
            $srvId = Database::insert(
                'INSERT INTO services (name, slug, short_description, overview, sections_json, main_image, icon_class, seo_title, meta_description, focus_keyword, status, display_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$name, $slug, $shortDesc, $overview, $secJson, $mainImage, $iconClass, $seoTitle, $metaDesc, $focusKw, $status, $order]
            );
        }
        Auth::logActivity(Auth::id(), 'service_saved', 'service', $srvId, 'Saved service: ' . $name);
        Helpers::setFlash('success', 'Service saved successfully.');
        Helpers::redirect(admin_url('services/form.php?id=' . $srvId));
    }
}

$sections = json_decode($service['sections_json'] ?? '[]', true) ?: [];
if (empty($sections)) {
    $sections = [['title' => '', 'body' => '']];
}
?>
<div class="mb-3"><a href="<?= e(admin_url('services/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Services</a></div>
<form method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="be-admin-card card mb-4">
                <div class="card-header">Service Information</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-semibold">Service Name *</label><input type="text" name="name" class="form-control" data-slug-source required value="<?= e($service['name'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Slug</label><input type="text" name="slug" class="form-control" data-slug-target value="<?= e($service['slug'] ?? '') ?>"></div>
                        <div class="col-12"><label class="form-label small fw-semibold">Short Description *</label><textarea name="short_description" rows="2" class="form-control" required><?= e($service['short_description'] ?? '') ?></textarea></div>
                        <div class="col-12"><label class="form-label small fw-semibold">Service Overview (HTML)</label><textarea name="overview" rows="4" class="form-control"><?= e($service['overview'] ?? '') ?></textarea></div>
                    </div>
                </div>
            </div>
            <div class="be-admin-card card">
                <div class="card-header">Structured Process / Detail Sections</div>
                <div class="card-body">
                    <?php foreach ($sections as $sec): ?>
                        <div class="p-3 mb-2 border rounded bg-light">
                            <input type="text" name="sec_title[]" class="form-control form-control-sm mb-2" placeholder="Section Heading" value="<?= e($sec['title'] ?? '') ?>">
                            <textarea name="sec_body[]" rows="2" class="form-control form-control-sm" placeholder="Section Details"><?= e($sec['body'] ?? '') ?></textarea>
                        </div>
                    <?php endforeach; ?>
                    <div class="p-3 border rounded">
                        <input type="text" name="sec_title[]" class="form-control form-control-sm mb-2" placeholder="Add new section heading...">
                        <textarea name="sec_body[]" rows="2" class="form-control form-control-sm" placeholder="New section details..."></textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="be-admin-card card mb-4">
                <div class="card-header">Settings &amp; Image</div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="published" <?= ($service['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option><option value="draft" <?= ($service['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Display Order</label><input type="number" name="display_order" class="form-control" value="<?= (int) ($service['display_order'] ?? 0) ?>"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Bootstrap Icon Class</label><input type="text" name="icon_class" class="form-control" value="<?= e($service['icon_class'] ?? 'bi-gear') ?>"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Service Image</label><input type="file" name="main_image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
                    <button type="submit" class="btn btn-warning text-white fw-semibold w-100" style="background:#C49A50;">Save Service</button>
                </div>
            </div>
            <div class="be-admin-card card">
                <div class="card-header">SEO Metadata</div>
                <div class="card-body">
                    <div class="mb-2"><label class="form-label small fw-semibold">SEO Title</label><input type="text" name="seo_title" class="form-control form-control-sm" value="<?= e($service['seo_title'] ?? '') ?>"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Meta Description</label><textarea name="meta_description" rows="2" class="form-control form-control-sm"><?= e($service['meta_description'] ?? '') ?></textarea></div>
                    <div><label class="form-label small fw-semibold">Focus Keyword</label><input type="text" name="focus_keyword" class="form-control form-control-sm" value="<?= e($service['focus_keyword'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
