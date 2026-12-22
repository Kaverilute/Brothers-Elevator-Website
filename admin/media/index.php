<?php
declare(strict_types=1);

$adminPageTitle = 'Media Library';
$activeAdminNav = 'media';
$requiredPermission = 'manage_media';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload' && !empty($_FILES['file'])) {
        $folder = in_array($_POST['folder'] ?? '', ['products', 'projects', 'gallery', 'blogs', 'logos'], true) ? $_POST['folder'] : 'gallery';
        $alt = Validator::cleanString($_POST['alt_text'] ?? '', 255);
        $up = Uploader::uploadImage($_FILES['file'], $folder, Auth::id(), $alt);
        if ($up['success']) {
            Helpers::setFlash('success', 'Image uploaded to media library: ' . $up['path']);
        } else {
            Helpers::setFlash('error', $up['message']);
        }
    } elseif ($action === 'delete') {
        $mid = (int) ($_POST['id'] ?? 0);
        $row = Database::fetch('SELECT file_path FROM media_library WHERE id = ?', [$mid]);
        if ($row) {
            $base = realpath(UPLOAD_PATH);
            $full = realpath(ROOT_PATH . '/' . $row['file_path']);
            if ($base && $full && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
                @unlink($full);
            }
            Database::execute('DELETE FROM media_library WHERE id = ?', [$mid]);
            Helpers::setFlash('success', 'Media deleted.');
        }
    }
    Helpers::redirect(admin_url('media/index.php'));
}

$files = Database::fetchAll('SELECT m.*, u.full_name FROM media_library m LEFT JOIN admin_users u ON u.id = m.uploaded_by ORDER BY m.created_at DESC');
?>
<div class="be-admin-card card p-4 mb-4">
    <h2 class="h6 mb-3">Upload New Image</h2>
    <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="upload">
        <div class="col-md-4"><label class="form-label small fw-semibold">Image File</label><input type="file" name="file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" required></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Folder</label><select name="folder" class="form-select form-select-sm"><option value="gallery">Gallery</option><option value="products">Products</option><option value="projects">Projects</option><option value="blogs">Blogs</option><option value="logos">Logos</option></select></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Alt Text</label><input type="text" name="alt_text" class="form-control form-control-sm"></div>
        <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100" style="background:#142D46;">Upload</button></div>
    </form>
</div>

<div class="row g-3">
    <?php if (!empty($files)): ?>
        <?php foreach ($files as $f): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="be-admin-card card p-2 h-100">
                    <img src="<?= e(asset($f['file_path'])) ?>" alt="<?= e($f['alt_text']) ?>" class="img-fluid rounded mb-2" style="aspect-ratio:4/3;object-fit:cover;">
                    <div class="small fw-semibold text-truncate"><?= e($f['file_name']) ?></div>
                    <div class="text-muted" style="font-size:0.72rem;"><?= e($f['file_path']) ?></div>
                    <form method="post" class="mt-2" onsubmit="return confirm('Delete file from server?');">
                        <?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12"><div class="be-admin-card card p-4 text-center text-muted small">No uploaded files yet. Built-in architectural visuals are located in <code>assets/images/</code>.</div></div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
