<?php
declare(strict_types=1);

$adminPageTitle = 'Project Editor';
$activeAdminNav = 'projects';
$requiredPermission = 'manage_projects';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$proj = $id > 0 ? Database::fetch('SELECT * FROM projects WHERE id = ? LIMIT 1', [$id]) : null;
$photos = $id > 0 ? Database::fetchAll('SELECT * FROM project_images WHERE project_id = ? ORDER BY display_order ASC', [$id]) : [];
$industries = Database::fetchAll('SELECT id, name FROM industries ORDER BY display_order ASC');
$products = Database::fetchAll('SELECT id, name FROM products ORDER BY display_order ASC');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    if (($_POST['action'] ?? '') === 'delete_photo') {
        Database::execute('DELETE FROM project_images WHERE id = ? AND project_id = ?', [(int) ($_POST['photo_id'] ?? 0), $id]);
        Helpers::setFlash('success', 'Photo deleted.');
        Helpers::redirect(admin_url('projects/form.php?id=' . $id));
    }

    $title = Validator::cleanString($_POST['title'] ?? '', 180);
    $slugIn = Validator::cleanString($_POST['slug'] ?? '', 200);
    $location = Validator::cleanString($_POST['location'] ?? 'Nashik, Maharashtra', 150);
    $industryId = !empty($_POST['industry_id']) ? (int) $_POST['industry_id'] : null;
    $productId = !empty($_POST['product_id']) ? (int) $_POST['product_id'] : null;
    $projCat = Validator::cleanString($_POST['project_category'] ?? '', 120);
    $elevType = Validator::cleanString($_POST['elevator_type'] ?? '', 120);
    $shortDesc = Validator::cleanString($_POST['short_description'] ?? '', 500);
    $fullDesc = Validator::sanitizeHtml($_POST['full_description'] ?? '');
    $compYear = Validator::cleanString($_POST['completion_year'] ?? '', 20);
    $isDemo = !empty($_POST['is_demo']) ? 1 : 0;
    $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $seoTitle = Validator::cleanString($_POST['seo_title'] ?? '', 180);
    $metaDesc = Validator::cleanString($_POST['meta_description'] ?? '', 320);
    $focusKw = Validator::cleanString($_POST['focus_keyword'] ?? '', 120);

    if ($title !== '') {
        $slug = Validator::ensureUniqueSlug('projects', $slugIn !== '' ? $slugIn : $title, $id > 0 ? $id : null);
        $featured = $proj['featured_image'] ?? 'assets/images/products/passenger-elevator.svg';
        if (!empty($_FILES['featured_image']) && ($_FILES['featured_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::uploadImage($_FILES['featured_image'], 'projects', Auth::id(), $title);
            if ($up['success']) $featured = $up['path'];
        }

        if ($id > 0) {
            Database::execute(
                'UPDATE projects SET industry_id=?, product_id=?, title=?, slug=?, location=?, project_category=?, elevator_type=?, short_description=?, full_description=?, completion_year=?, featured_image=?, is_demo=?, status=?, seo_title=?, meta_description=?, focus_keyword=? WHERE id=?',
                [$industryId, $productId, $title, $slug, $location, $projCat, $elevType, $shortDesc, $fullDesc, $compYear, $featured, $isDemo, $status, $seoTitle, $metaDesc, $focusKw, $id]
            );
            $pid = $id;
        } else {
            $pid = Database::insert(
                'INSERT INTO projects (industry_id, product_id, title, slug, location, project_category, elevator_type, short_description, full_description, completion_year, featured_image, is_demo, status, seo_title, meta_description, focus_keyword)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$industryId, $productId, $title, $slug, $location, $projCat, $elevType, $shortDesc, $fullDesc, $compYear, $featured, $isDemo, $status, $seoTitle, $metaDesc, $focusKw]
            );
        }

        if (!empty($_FILES['project_photos']['name'][0])) {
            $cnt = count($_FILES['project_photos']['name']);
            for ($i = 0; $i < $cnt; $i++) {
                $f = [
                    'name' => $_FILES['project_photos']['name'][$i],
                    'type' => $_FILES['project_photos']['type'][$i],
                    'tmp_name' => $_FILES['project_photos']['tmp_name'][$i],
                    'error' => $_FILES['project_photos']['error'][$i],
                    'size' => $_FILES['project_photos']['size'][$i],
                ];
                if ($f['error'] === UPLOAD_ERR_OK) {
                    $up = Uploader::uploadImage($f, 'projects', Auth::id(), $title);
                    if ($up['success']) {
                        Database::insert('INSERT INTO project_images (project_id, image_path, caption, display_order) VALUES (?, ?, ?, ?)', [$pid, $up['path'], $title, $i + 1]);
                    }
                }
            }
        }

        Auth::logActivity(Auth::id(), 'project_saved', 'project', $pid, 'Saved project: ' . $title);
        Helpers::setFlash('success', 'Project saved.');
        Helpers::redirect(admin_url('projects/form.php?id=' . $pid));
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('projects/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Projects</a></div>
<form method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="be-admin-card card p-4">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Project Name *</label><input type="text" name="title" class="form-control" data-slug-source required value="<?= e($proj['title'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Slug</label><input type="text" name="slug" class="form-control" data-slug-target value="<?= e($proj['slug'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Location *</label><input type="text" name="location" class="form-control" required value="<?= e($proj['location'] ?? 'Nashik, Maharashtra') ?>"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Completion Year</label><input type="text" name="completion_year" class="form-control" value="<?= e($proj['completion_year'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Industry</label><select name="industry_id" class="form-select"><option value="">Select Industry</option><?php foreach ($industries as $ind): ?><option value="<?= (int) $ind['id'] ?>" <?= (int) ($proj['industry_id'] ?? 0) === (int) $ind['id'] ? 'selected' : '' ?>><?= e($ind['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Elevator Product</label><select name="product_id" class="form-select"><option value="">Select Product</option><?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($proj['product_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Project Category Label</label><input type="text" name="project_category" class="form-control" value="<?= e($proj['project_category'] ?? '') ?>" placeholder="e.g. Residential Buildings"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Elevator Type Label</label><input type="text" name="elevator_type" class="form-control" value="<?= e($proj['elevator_type'] ?? '') ?>" placeholder="e.g. Passenger Elevator"></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Short Description</label><textarea name="short_description" rows="2" class="form-control"><?= e($proj['short_description'] ?? '') ?></textarea></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Full Description (HTML)</label><textarea name="full_description" rows="5" class="form-control"><?= e($proj['full_description'] ?? '') ?></textarea></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="be-admin-card card p-4 mb-4">
                <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="draft" <?= ($proj['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft (Unpublished)</option><option value="published" <?= ($proj['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option></select></div>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_demo" value="1" id="demoProj" <?= !empty($proj['is_demo']) ? 'checked' : '' ?>><label class="form-check-label small" for="demoProj">Mark as Demo / Placeholder</label></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Featured Image</label><input type="file" name="featured_image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Upload Project Photos</label><input type="file" name="project_photos[]" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" multiple></div>
                <button type="submit" class="btn btn-warning text-white fw-semibold w-100" style="background:#C49A50;">Save Project</button>
            </div>
            <div class="be-admin-card card p-4">
                <h2 class="h6 mb-3">SEO Metadata</h2>
                <div class="mb-2"><label class="form-label small fw-semibold">SEO Title</label><input type="text" name="seo_title" class="form-control form-control-sm" value="<?= e($proj['seo_title'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Meta Description</label><textarea name="meta_description" rows="2" class="form-control form-control-sm"><?= e($proj['meta_description'] ?? '') ?></textarea></div>
                <div><label class="form-label small fw-semibold">Focus Keyword</label><input type="text" name="focus_keyword" class="form-control form-control-sm" value="<?= e($proj['focus_keyword'] ?? '') ?>"></div>
            </div>
        </div>
    </div>
</form>

<?php if (!empty($photos)): ?>
<div class="be-admin-card card mt-4 p-4">
    <h2 class="h6 mb-3">Project Photographs</h2>
    <div class="row g-3">
        <?php foreach ($photos as $ph): ?>
            <div class="col-6 col-md-3">
                <img src="<?= e(asset($ph['image_path'])) ?>" class="img-fluid rounded border mb-2" style="aspect-ratio:4/3;object-fit:cover;">
                <form method="post">
                    <?= Csrf::field() ?><input type="hidden" name="action" value="delete_photo"><input type="hidden" name="photo_id" value="<?= (int) $ph['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100">Delete Photo</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
