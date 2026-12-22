<?php
declare(strict_types=1);

$adminPageTitle = 'Industry Editor';
$activeAdminNav = 'industries';
$requiredPermission = 'manage_industries';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$ind = $id > 0 ? Database::fetch('SELECT * FROM industries WHERE id = ? LIMIT 1', [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $name = Validator::cleanString($_POST['name'] ?? '', 160);
    $slugIn = Validator::cleanString($_POST['slug'] ?? '', 180);
    $short = Validator::cleanString($_POST['short_description'] ?? '', 500);
    $full = Validator::sanitizeHtml($_POST['full_description'] ?? '');
    $suitable = Validator::cleanString($_POST['suitable_elevators'] ?? '', 500);
    $icon = Validator::cleanString($_POST['icon_class'] ?? 'bi-building', 80);
    $order = (int) ($_POST['display_order'] ?? 0);
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

    if ($name !== '' && $short !== '') {
        $slug = Validator::ensureUniqueSlug('industries', $slugIn !== '' ? $slugIn : $name, $id > 0 ? $id : null);
        $img = $ind['image_path'] ?? 'assets/images/industries/industry-residential.svg';
        if (!empty($_FILES['image_path']) && ($_FILES['image_path']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::uploadImage($_FILES['image_path'], 'gallery', Auth::id(), $name);
            if ($up['success']) $img = $up['path'];
        }
        if ($id > 0) {
            Database::execute('UPDATE industries SET name=?, slug=?, short_description=?, full_description=?, suitable_elevators=?, image_path=?, icon_class=?, display_order=?, status=? WHERE id=?',
                [$name, $slug, $short, $full, $suitable, $img, $icon, $order, $status, $id]);
            $newId = $id;
        } else {
            $newId = Database::insert('INSERT INTO industries (name, slug, short_description, full_description, suitable_elevators, image_path, icon_class, display_order, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$name, $slug, $short, $full, $suitable, $img, $icon, $order, $status]);
        }
        Helpers::setFlash('success', 'Industry saved.');
        Helpers::redirect(admin_url('industries/form.php?id=' . $newId));
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('industries/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Industries</a></div>
<form method="post" enctype="multipart/form-data" class="be-admin-card card p-4" style="max-width: 820px;">
    <?= Csrf::field() ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label small fw-semibold">Industry Name *</label><input type="text" name="name" class="form-control" data-slug-source required value="<?= e($ind['name'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Slug</label><input type="text" name="slug" class="form-control" data-slug-target value="<?= e($ind['slug'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label small fw-semibold">Short Description *</label><textarea name="short_description" rows="2" class="form-control" required><?= e($ind['short_description'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label small fw-semibold">Full Description (HTML)</label><textarea name="full_description" rows="4" class="form-control"><?= e($ind['full_description'] ?? '') ?></textarea></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Suitable Elevators</label><input type="text" name="suitable_elevators" class="form-control" value="<?= e($ind['suitable_elevators'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Bootstrap Icon</label><input type="text" name="icon_class" class="form-control" value="<?= e($ind['icon_class'] ?? 'bi-building') ?>"></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Order</label><input type="number" name="display_order" class="form-control" value="<?= (int) ($ind['display_order'] ?? 0) ?>"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Image</label><input type="file" name="image_path" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="published" <?= ($ind['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option><option value="draft" <?= ($ind['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select></div>
        <div class="col-12"><button type="submit" class="btn btn-primary" style="background:#142D46;">Save Industry</button></div>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
