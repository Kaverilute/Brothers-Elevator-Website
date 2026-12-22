<?php
declare(strict_types=1);

$adminPageTitle = 'Blog Article Editor';
$activeAdminNav = 'blogs';
$requiredPermission = 'manage_blogs';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$blog = $id > 0 ? Database::fetch('SELECT * FROM blogs WHERE id = ? LIMIT 1', [$id]) : null;
$categories = Database::fetchAll('SELECT * FROM blog_categories ORDER BY name ASC');
$existingTags = $id > 0 ? Database::fetchAll('SELECT bt.name FROM blog_tags bt INNER JOIN blog_tag_relations btr ON btr.tag_id = bt.id WHERE btr.blog_id = ?', [$id]) : [];
$tagsStr = implode(', ', array_column($existingTags, 'name'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $title = Validator::cleanString($_POST['title'] ?? '', 220);
    $slugIn = Validator::cleanString($_POST['slug'] ?? '', 240);
    $catId = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $author = Validator::cleanString($_POST['author_name'] ?? 'Brothers Elevator Editorial Team', 120);
    $pubDate = Validator::cleanString($_POST['published_at'] ?? '', 30);
    $excerpt = Validator::cleanString($_POST['excerpt'] ?? '', 500);
    $content = Validator::sanitizeHtml($_POST['content'] ?? '');
    $seoTitle = Validator::cleanString($_POST['seo_title'] ?? '', 180);
    $metaDesc = Validator::cleanString($_POST['meta_description'] ?? '', 320);
    $focusKw = Validator::cleanString($_POST['focus_keyword'] ?? '', 120);
    $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $featured = !empty($_POST['is_featured']) ? 1 : 0;
    $tagInput = Validator::cleanString($_POST['tags'] ?? '', 500);

    if ($title !== '') {
        $slug = Validator::ensureUniqueSlug('blogs', $slugIn !== '' ? $slugIn : $title, $id > 0 ? $id : null);
        $img = $blog['featured_image'] ?? 'assets/images/products/passenger-elevator.svg';
        if (!empty($_FILES['featured_image']) && ($_FILES['featured_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::uploadImage($_FILES['featured_image'], 'blogs', Auth::id(), $title);
            if ($up['success']) $img = $up['path'];
        }
        $pubDateVal = $pubDate !== '' ? date('Y-m-d H:i:s', strtotime($pubDate)) : ($status === 'published' ? date('Y-m-d H:i:s') : null);

        if ($id > 0) {
            Database::execute(
                'UPDATE blogs SET category_id=?, author_name=?, title=?, slug=?, excerpt=?, content=?, featured_image=?, published_at=?, seo_title=?, meta_description=?, focus_keyword=?, status=?, is_featured=? WHERE id=?',
                [$catId, $author, $title, $slug, $excerpt, $content, $img, $pubDateVal, $seoTitle, $metaDesc, $focusKw, $status, $featured, $id]
            );
            $bid = $id;
        } else {
            $bid = Database::insert(
                'INSERT INTO blogs (category_id, author_id, author_name, title, slug, excerpt, content, featured_image, published_at, seo_title, meta_description, focus_keyword, status, is_featured)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$catId, Auth::id(), $author, $title, $slug, $excerpt, $content, $img, $pubDateVal, $seoTitle, $metaDesc, $focusKw, $status, $featured]
            );
        }

        // Sync comma-separated tags
        Database::execute('DELETE FROM blog_tag_relations WHERE blog_id = ?', [$bid]);
        if ($tagInput !== '') {
            foreach (array_unique(array_filter(array_map('trim', explode(',', $tagInput)))) as $tName) {
                $tSlug = Validator::slugify($tName);
                $tagId = (int) Database::fetchColumn('SELECT id FROM blog_tags WHERE slug = ? LIMIT 1', [$tSlug]);
                if ($tagId === 0) {
                    $tagId = Database::insert('INSERT INTO blog_tags (name, slug) VALUES (?, ?)', [$tName, $tSlug]);
                }
                Database::execute('INSERT IGNORE INTO blog_tag_relations (blog_id, tag_id) VALUES (?, ?)', [$bid, $tagId]);
            }
        }

        Auth::logActivity(Auth::id(), 'blog_saved', 'blog', $bid, 'Saved blog: ' . $title);
        Helpers::setFlash('success', 'Article saved.');
        Helpers::redirect(admin_url('blogs/form.php?id=' . $bid));
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('blogs/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Blog</a></div>
<form method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="be-admin-card card p-4">
                <div class="mb-3"><label class="form-label small fw-semibold">Article Title *</label><input type="text" name="title" class="form-control" data-slug-source required value="<?= e($blog['title'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">URL Slug</label><input type="text" name="slug" class="form-control" data-slug-target value="<?= e($blog['slug'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Excerpt</label><textarea name="excerpt" rows="2" class="form-control"><?= e($blog['excerpt'] ?? '') ?></textarea></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Article Content (Safe HTML)</label><textarea name="content" rows="12" class="form-control"><?= e($blog['content'] ?? '') ?></textarea></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="be-admin-card card p-4 mb-4">
                <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="draft" <?= ($blog['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option><option value="published" <?= ($blog['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option></select></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Category</label><select name="category_id" class="form-select"><option value="">Select Category</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) ($blog['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Tags (comma separated)</label><input type="text" name="tags" class="form-control" value="<?= e($tagsStr) ?>" placeholder="e.g. Nashik, Passenger Lift, AMC"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Author Name</label><input type="text" name="author_name" class="form-control" value="<?= e($blog['author_name'] ?? 'Brothers Elevator Editorial Team') ?>"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Publication Date</label><input type="date" name="published_at" class="form-control" value="<?= !empty($blog['published_at']) ? date('Y-m-d', strtotime($blog['published_at'])) : '' ?>"></div>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="featBlog" <?= !empty($blog['is_featured']) ? 'checked' : '' ?>><label class="form-check-label small" for="featBlog">Featured Article</label></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Featured Image</label><input type="file" name="featured_image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
                <button type="submit" class="btn btn-warning text-white fw-semibold w-100" style="background:#C49A50;">Save Article</button>
            </div>
            <div class="be-admin-card card p-4">
                <h2 class="h6 mb-3">SEO Metadata</h2>
                <div class="mb-2"><label class="form-label small fw-semibold">SEO Title</label><input type="text" name="seo_title" class="form-control form-control-sm" value="<?= e($blog['seo_title'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Meta Description</label><textarea name="meta_description" rows="2" class="form-control form-control-sm"><?= e($blog['meta_description'] ?? '') ?></textarea></div>
                <div><label class="form-label small fw-semibold">Focus Keyword</label><input type="text" name="focus_keyword" class="form-control form-control-sm" value="<?= e($blog['focus_keyword'] ?? '') ?>"></div>
            </div>
        </div>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
