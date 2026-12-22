<?php
declare(strict_types=1);

$adminPageTitle = 'CMS Page Editor';
$activeAdminNav = 'pages';
$requiredPermission = 'manage_pages';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$page = $id > 0 ? Database::fetch('SELECT * FROM pages WHERE id = ? LIMIT 1', [$id]) : null;
$slug = $page['slug'] ?? '';
$pageType = $page['page_type'] ?? 'custom';
$jsonData = json_decode($page['content_json'] ?? '{}', true) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $title = Validator::cleanString($_POST['title'] ?? '', 180);
    $heroTitle = Validator::cleanString($_POST['hero_title'] ?? '', 220);
    $heroSubtitle = Validator::cleanString($_POST['hero_subtitle'] ?? '', 320);
    $seoTitle = Validator::cleanString($_POST['seo_title'] ?? '', 180);
    $metaDesc = Validator::cleanString($_POST['meta_description'] ?? '', 320);
    $focusKw = Validator::cleanString($_POST['focus_keyword'] ?? '', 120);
    $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $contentHtml = Validator::sanitizeHtml($_POST['content_html'] ?? '');

    $newJson = $jsonData;
    if ($slug === 'home') {
        $newJson['hero_description'] = Validator::cleanString($_POST['hero_description'] ?? '', 1000);
        $newJson['hero_primary_cta_text'] = Validator::cleanString($_POST['hero_primary_cta_text'] ?? '', 80);
        $newJson['hero_primary_cta_url'] = Validator::cleanString($_POST['hero_primary_cta_url'] ?? 'products', 120);
        $newJson['hero_secondary_cta_text'] = Validator::cleanString($_POST['hero_secondary_cta_text'] ?? '', 80);
        $newJson['hero_secondary_cta_url'] = Validator::cleanString($_POST['hero_secondary_cta_url'] ?? 'request-quote', 120);
        $newJson['about_heading'] = Validator::cleanString($_POST['about_heading'] ?? '', 220);
        $newJson['about_body'] = Validator::cleanString($_POST['about_body'] ?? '', 4000);
        $newJson['quality_heading'] = Validator::cleanString($_POST['quality_heading'] ?? '', 220);
        $newJson['quality_body'] = Validator::cleanString($_POST['quality_body'] ?? '', 2000);
        $newJson['final_cta_heading'] = Validator::cleanString($_POST['final_cta_heading'] ?? '', 220);
        $newJson['final_cta_body'] = Validator::cleanString($_POST['final_cta_body'] ?? '', 500);

        $whyTitles = $_POST['why_title'] ?? [];
        $whyDescs = $_POST['why_desc'] ?? [];
        $whyIcons = $_POST['why_icon'] ?? [];
        $whyList = [];
        for ($i = 0; $i < count($whyTitles); $i++) {
            $t = Validator::cleanString($whyTitles[$i] ?? '', 120);
            $d = Validator::cleanString($whyDescs[$i] ?? '', 400);
            $ic = Validator::cleanString($whyIcons[$i] ?? 'bi-check2-circle', 60);
            if ($t !== '') {
                $whyList[] = ['title' => $t, 'desc' => $d, 'icon' => $ic];
            }
        }
        if (!empty($whyList)) {
            $newJson['why_choose_us'] = $whyList;
        }
    } elseif ($slug === 'about-us') {
        $newJson['company_intro'] = Validator::cleanString($_POST['company_intro'] ?? '', 2000);
        $newJson['company_background'] = Validator::cleanString($_POST['company_background'] ?? '', 3000);
        $newJson['mission'] = Validator::cleanString($_POST['mission'] ?? '', 1500);
        $newJson['vision'] = Validator::cleanString($_POST['vision'] ?? '', 1500);
        $newJson['commitment_to_quality'] = Validator::cleanString($_POST['commitment_to_quality'] ?? '', 2000);

        $valTitles = $_POST['val_title'] ?? [];
        $valDescs = $_POST['val_desc'] ?? [];
        $valList = [];
        for ($i = 0; $i < count($valTitles); $i++) {
            $t = Validator::cleanString($valTitles[$i] ?? '', 100);
            $d = Validator::cleanString($valDescs[$i] ?? '', 400);
            if ($t !== '') {
                $valList[] = ['title' => $t, 'desc' => $d];
            }
        }
        if (!empty($valList)) {
            $newJson['core_values'] = $valList;
        }
    }

    $jsonEncoded = !empty($newJson) ? json_encode($newJson, JSON_UNESCAPED_UNICODE) : null;

    if ($title !== '') {
        if ($id > 0) {
            Database::execute(
                'UPDATE pages SET title=?, hero_title=?, hero_subtitle=?, content_json=?, content_html=?, seo_title=?, meta_description=?, focus_keyword=?, status=? WHERE id=?',
                [$title, $heroTitle, $heroSubtitle, $jsonEncoded, $contentHtml, $seoTitle, $metaDesc, $focusKw, $status, $id]
            );
            $pid = $id;
        } else {
            $slugIn = Validator::cleanString($_POST['slug'] ?? '', 180);
            $newSlug = Validator::ensureUniqueSlug('pages', $slugIn !== '' ? $slugIn : $title);
            $pid = Database::insert(
                'INSERT INTO pages (title, slug, page_type, hero_title, hero_subtitle, content_html, seo_title, meta_description, focus_keyword, status) VALUES (?, ?, "custom", ?, ?, ?, ?, ?, ?, ?)',
                [$title, $newSlug, $heroTitle, $heroSubtitle, $contentHtml, $seoTitle, $metaDesc, $focusKw, $status]
            );
        }
        Auth::logActivity(Auth::id(), 'page_updated', 'page', $pid, 'Saved CMS page: ' . $title);
        Helpers::setFlash('success', 'Page saved successfully.');
        Helpers::redirect(admin_url('pages/form.php?id=' . $pid));
    }
}
?>
<div class="mb-3"><a href="<?= e(admin_url('pages/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Pages</a></div>
<form method="post">
    <?= Csrf::field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="be-admin-card card p-4 mb-4">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Page Title *</label><input type="text" name="title" class="form-control" data-slug-source required value="<?= e($page['title'] ?? '') ?>"></div>
                    <?php if ($id === 0): ?>
                        <div class="col-md-6"><label class="form-label small fw-semibold">URL Slug</label><input type="text" name="slug" class="form-control" data-slug-target></div>
                    <?php else: ?>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Slug</label><input type="text" class="form-control" value="/<?= e($slug) ?>" disabled></div>
                    <?php endif; ?>
                    <div class="col-12"><label class="form-label small fw-semibold">Hero Heading</label><input type="text" name="hero_title" class="form-control" value="<?= e($page['hero_title'] ?? '') ?>"></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Hero Subtitle</label><input type="text" name="hero_subtitle" class="form-control" value="<?= e($page['hero_subtitle'] ?? '') ?>"></div>
                </div>
            </div>

            <?php if ($slug === 'home'): ?>
                <div class="be-admin-card card p-4 mb-4">
                    <h2 class="h6 mb-3">Homepage Sections</h2>
                    <div class="mb-3"><label class="form-label small fw-semibold">Hero Description</label><textarea name="hero_description" rows="2" class="form-control"><?= e($jsonData['hero_description'] ?? '') ?></textarea></div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6"><label class="form-label small fw-semibold">Primary CTA Text</label><input type="text" name="hero_primary_cta_text" class="form-control form-control-sm" value="<?= e($jsonData['hero_primary_cta_text'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Primary CTA Path</label><input type="text" name="hero_primary_cta_url" class="form-control form-control-sm" value="<?= e($jsonData['hero_primary_cta_url'] ?? 'products') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Secondary CTA Text</label><input type="text" name="hero_secondary_cta_text" class="form-control form-control-sm" value="<?= e($jsonData['hero_secondary_cta_text'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Secondary CTA Path</label><input type="text" name="hero_secondary_cta_url" class="form-control form-control-sm" value="<?= e($jsonData['hero_secondary_cta_url'] ?? 'request-quote') ?>"></div>
                    </div>
                    <div class="mb-3"><label class="form-label small fw-semibold">About Intro Heading</label><input type="text" name="about_heading" class="form-control" value="<?= e($jsonData['about_heading'] ?? '') ?>"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">About Intro Paragraphs</label><textarea name="about_body" rows="5" class="form-control"><?= e($jsonData['about_body'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Quality Commitment Heading</label><input type="text" name="quality_heading" class="form-control" value="<?= e($jsonData['quality_heading'] ?? '') ?>"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Quality Commitment Text</label><textarea name="quality_body" rows="3" class="form-control"><?= e($jsonData['quality_body'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Final CTA Heading</label><input type="text" name="final_cta_heading" class="form-control" value="<?= e($jsonData['final_cta_heading'] ?? '') ?>"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Final CTA Description</label><input type="text" name="final_cta_body" class="form-control" value="<?= e($jsonData['final_cta_body'] ?? '') ?>"></div>

                    <h3 class="h6 mt-4 mb-2">Why Choose Us Cards</h3>
                    <?php foreach (($jsonData['why_choose_us'] ?? []) as $wc): ?>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4"><input type="text" name="why_title[]" class="form-control form-control-sm" value="<?= e($wc['title'] ?? '') ?>" placeholder="Title"></div>
                            <div class="col-md-2"><input type="text" name="why_icon[]" class="form-control form-control-sm" value="<?= e($wc['icon'] ?? 'bi-check2-circle') ?>" placeholder="bi-icon"></div>
                            <div class="col-md-6"><input type="text" name="why_desc[]" class="form-control form-control-sm" value="<?= e($wc['desc'] ?? '') ?>" placeholder="Description"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($slug === 'about-us'): ?>
                <div class="be-admin-card card p-4 mb-4">
                    <h2 class="h6 mb-3">About Us Sections</h2>
                    <div class="mb-3"><label class="form-label small fw-semibold">Company Introduction</label><textarea name="company_intro" rows="3" class="form-control"><?= e($jsonData['company_intro'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Company Background</label><textarea name="company_background" rows="3" class="form-control"><?= e($jsonData['company_background'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Mission Statement</label><textarea name="mission" rows="2" class="form-control"><?= e($jsonData['mission'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Vision Statement</label><textarea name="vision" rows="2" class="form-control"><?= e($jsonData['vision'] ?? '') ?></textarea></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Commitment to Quality</label><textarea name="commitment_to_quality" rows="3" class="form-control"><?= e($jsonData['commitment_to_quality'] ?? '') ?></textarea></div>
                    <h3 class="h6 mt-4 mb-2">Core Values</h3>
                    <?php foreach (($jsonData['core_values'] ?? []) as $cv): ?>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4"><input type="text" name="val_title[]" class="form-control form-control-sm" value="<?= e($cv['title'] ?? '') ?>"></div>
                            <div class="col-md-8"><input type="text" name="val_desc[]" class="form-control form-control-sm" value="<?= e($cv['desc'] ?? '') ?>"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="be-admin-card card p-4 mb-4">
                    <label class="form-label small fw-semibold">Page Body Content (Safe HTML)</label>
                    <textarea name="content_html" rows="14" class="form-control"><?= e($page['content_html'] ?? '') ?></textarea>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="be-admin-card card p-4 mb-4">
                <div class="mb-3"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select"><option value="published" <?= ($page['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option><option value="draft" <?= ($page['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select></div>
                <button type="submit" class="btn btn-warning text-white fw-semibold w-100" style="background:#C49A50;">Save Page Content</button>
            </div>
            <div class="be-admin-card card p-4">
                <h2 class="h6 mb-3">SEO Metadata</h2>
                <div class="mb-2"><label class="form-label small fw-semibold">SEO Title</label><input type="text" name="seo_title" class="form-control form-control-sm" value="<?= e($page['seo_title'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Meta Description</label><textarea name="meta_description" rows="2" class="form-control form-control-sm"><?= e($page['meta_description'] ?? '') ?></textarea></div>
                <div><label class="form-label small fw-semibold">Focus Keyword</label><input type="text" name="focus_keyword" class="form-control form-control-sm" value="<?= e($page['focus_keyword'] ?? '') ?>"></div>
            </div>
        </div>
    </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
