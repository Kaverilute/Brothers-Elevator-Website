<?php
declare(strict_types=1);

$adminPageTitle = 'Gallery Management';
$activeAdminNav = 'gallery';
$requiredPermission = 'manage_gallery';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? '';
    $gid = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete' && $gid > 0) {
        Database::execute('DELETE FROM gallery WHERE id = ?', [$gid]);
        Helpers::setFlash('success', 'Gallery item deleted.');
    } elseif ($action === 'update_item' && $gid > 0) {
        $title = Validator::cleanString($_POST['title'] ?? '', 180);
        $cat = Validator::cleanString($_POST['category'] ?? 'Elevator Cabins', 80);
        $desc = Validator::cleanString($_POST['description'] ?? '', 1000);
        $order = (int) ($_POST['display_order'] ?? 0);
        $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
        Database::execute('UPDATE gallery SET title=?, category=?, description=?, display_order=?, status=? WHERE id=?', [$title, $cat, $desc, $order, $status, $gid]);
        Helpers::setFlash('success', 'Gallery item updated.');
    }
    Helpers::redirect(admin_url('gallery/index.php'));
}

$items = Database::fetchAll('SELECT * FROM gallery ORDER BY display_order ASC, id DESC');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted small mb-0">Upload, categorize, reorder and publish gallery visuals.</p>
    <a href="<?= e(admin_url('gallery/upload.php')) ?>" class="btn btn-sm btn-primary" style="background:#142D46;"><i class="bi bi-cloud-upload me-1"></i>Upload Images</a>
</div>

<div class="row g-3">
    <?php foreach ($items as $it): ?>
        <div class="col-md-6 col-xl-4">
            <div class="be-admin-card card h-100 p-3">
                <img src="<?= e(asset($it['image_path'])) ?>" alt="<?= e($it['title']) ?>" class="img-fluid rounded border mb-3" style="aspect-ratio:4/3;object-fit:cover;">
                <form method="post" class="flex-grow-1 d-flex flex-column gap-2">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="update_item">
                    <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                    <input type="text" name="title" class="form-control form-control-sm" value="<?= e($it['title']) ?>" required>
                    <select name="category" class="form-select form-select-sm">
                        <?php foreach (GALLERY_CATEGORIES as $gc): ?>
                            <option value="<?= e($gc) ?>" <?= $it['category'] === $gc ? 'selected' : '' ?>><?= e($gc) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Description"><?= e($it['description'] ?? '') ?></textarea>
                    <div class="row g-2">
                        <div class="col-6"><input type="number" name="display_order" class="form-control form-control-sm" value="<?= (int) $it['display_order'] ?>" title="Order"></div>
                        <div class="col-6">
                            <select name="status" class="form-select form-select-sm">
                                <option value="published" <?= $it['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                                <option value="draft" <?= $it['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-1">
                        <button type="submit" class="btn btn-sm btn-outline-primary flex-fill">Save</button>
                </form>
                        <form method="post" onsubmit="return confirm('Delete this gallery image?');">
                            <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
