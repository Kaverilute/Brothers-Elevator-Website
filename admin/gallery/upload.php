<?php
declare(strict_types=1);

$adminPageTitle = 'Upload Gallery Images';
$activeAdminNav = 'gallery';
$requiredPermission = 'manage_gallery';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $titleBase = Validator::cleanString($_POST['title'] ?? 'Gallery Image', 160);
    $category  = Validator::cleanString($_POST['category'] ?? 'Elevator Cabins', 80);
    if (!in_array($category, GALLERY_CATEGORIES, true)) {
        $category = 'Elevator Cabins';
    }
    $desc   = Validator::cleanString($_POST['description'] ?? '', 1000);
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

    $uploaded = 0;
    if (!empty($_FILES['images']['name'][0])) {
        $cnt = count($_FILES['images']['name']);
        for ($i = 0; $i < $cnt; $i++) {
            $file = [
                'name'     => $_FILES['images']['name'][$i],
                'type'     => $_FILES['images']['type'][$i],
                'tmp_name' => $_FILES['images']['tmp_name'][$i],
                'error'    => $_FILES['images']['error'][$i],
                'size'     => $_FILES['images']['size'][$i],
            ];
            if ($file['error'] === UPLOAD_ERR_OK) {
                $title = $cnt > 1 ? "{$titleBase} (" . ($i + 1) . ")" : $titleBase;
                $up = Uploader::uploadImage($file, 'gallery', Auth::id(), $title);
                if ($up['success']) {
                    Database::insert(
                        'INSERT INTO gallery (title, description, category, image_path, alt_text, display_order, is_demo, status) VALUES (?, ?, ?, ?, ?, ?, 0, ?)',
                        [$title, $desc, $category, $up['path'], $title, $i + 1, $status]
                    );
                    $uploaded++;
                }
            }
        }
    }

    if ($uploaded > 0) {
        Auth::logActivity(Auth::id(), 'gallery_uploaded', 'gallery', null, "Uploaded {$uploaded} gallery image(s)");
        Helpers::setFlash('success', "Uploaded {$uploaded} image(s) successfully.");
        Helpers::redirect(admin_url('gallery/index.php'));
    } else {
        Helpers::setFlash('error', 'Please select at least one valid JPG, PNG or WebP image.');
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('gallery/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Gallery</a></div>
<form method="post" enctype="multipart/form-data" class="be-admin-card card p-4" style="max-width: 680px;">
    <?= Csrf::field() ?>
    <div class="mb-3"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
    <div class="mb-3">
        <label class="form-label small fw-semibold">Category *</label>
        <select name="category" class="form-select">
            <?php foreach (GALLERY_CATEGORIES as $gc): ?>
                <option value="<?= e($gc) ?>"><?= e($gc) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3"><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
    <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="published">Published</option><option value="draft">Draft</option></select></div>
    <div class="mb-3"><label class="form-label small fw-semibold">Select Image(s) (JPG, PNG, WebP — Max 5MB each)</label><input type="file" name="images[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple required></div>
    <button type="submit" class="btn btn-primary" style="background:#142D46;">Upload to Gallery</button>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
