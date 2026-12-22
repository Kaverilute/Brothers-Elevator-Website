<?php
declare(strict_types=1);

$adminPageTitle = 'FAQ Editor';
$activeAdminNav = 'faqs';
$requiredPermission = 'manage_faqs';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$faq = $id > 0 ? Database::fetch('SELECT * FROM faqs WHERE id = ? LIMIT 1', [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $q = Validator::cleanString($_POST['question'] ?? '', 300);
    $a = Validator::cleanString($_POST['answer'] ?? '', 3000);
    $cat = Validator::cleanString($_POST['category'] ?? 'General', 80);
    $order = (int) ($_POST['display_order'] ?? 0);
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

    if ($q !== '' && $a !== '') {
        if ($id > 0) {
            Database::execute('UPDATE faqs SET question=?, answer=?, category=?, display_order=?, status=? WHERE id=?', [$q, $a, $cat, $order, $status, $id]);
        } else {
            Database::insert('INSERT INTO faqs (question, answer, category, display_order, status) VALUES (?, ?, ?, ?, ?)', [$q, $a, $cat, $order, $status]);
        }
        Helpers::setFlash('success', 'FAQ saved.');
        Helpers::redirect(admin_url('faqs/index.php'));
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('faqs/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to FAQs</a></div>
<form method="post" class="be-admin-card card p-4" style="max-width: 720px;">
    <?= Csrf::field() ?>
    <div class="mb-3"><label class="form-label small fw-semibold">Question *</label><input type="text" name="question" class="form-control" required value="<?= e($faq['question'] ?? '') ?>"></div>
    <div class="mb-3"><label class="form-label small fw-semibold">Answer *</label><textarea name="answer" rows="4" class="form-control" required><?= e($faq['answer'] ?? '') ?></textarea></div>
    <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label small fw-semibold">Category</label><input type="text" name="category" class="form-control" value="<?= e($faq['category'] ?? 'General') ?>"></div>
        <div class="col-md-4"><label class="form-label small fw-semibold">Order</label><input type="number" name="display_order" class="form-control" value="<?= (int) ($faq['display_order'] ?? 0) ?>"></div>
        <div class="col-md-4"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="published" <?= ($faq['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option><option value="draft" <?= ($faq['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select></div>
    </div>
    <button type="submit" class="btn btn-primary" style="background:#142D46;">Save FAQ</button>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
