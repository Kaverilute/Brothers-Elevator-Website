<?php
declare(strict_types=1);

$adminPageTitle = 'Product Editor';
$activeAdminNav = 'products';
$requiredPermission = 'manage_products';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$product = $id > 0 ? Database::fetch('SELECT * FROM products WHERE id = ? LIMIT 1', [$id]) : null;
$specs = $id > 0 ? (Database::fetch('SELECT * FROM product_specifications WHERE product_id = ? LIMIT 1', [$id]) ?? []) : [];
$gallery = $id > 0 ? Database::fetchAll('SELECT * FROM product_images WHERE product_id = ? ORDER BY display_order ASC, id ASC', [$id]) : [];
$categories = Database::fetchAll('SELECT id, name FROM product_categories ORDER BY display_order ASC, name ASC');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();

    if (($_POST['action'] ?? '') === 'delete_gallery_img') {
        $imgId = (int) ($_POST['img_id'] ?? 0);
        Database::execute('DELETE FROM product_images WHERE id = ? AND product_id = ?', [$imgId, $id]);
        Helpers::setFlash('success', 'Gallery image removed.');
        Helpers::redirect(admin_url('products/form.php?id=' . $id));
    }

    $name        = Validator::cleanString($_POST['name'] ?? '', 160);
    $slugInput   = Validator::cleanString($_POST['slug'] ?? '', 180);
    $categoryId  = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $shortDesc   = Validator::cleanString($_POST['short_description'] ?? '', 500);
    $fullDesc    = Validator::sanitizeHtml($_POST['full_description'] ?? '');
    $features    = Validator::cleanString($_POST['key_features'] ?? '', 4000);
    $benefits    = Validator::cleanString($_POST['benefits'] ?? '', 4000);
    $apps        = Validator::cleanString($_POST['applications'] ?? '', 3000);
    $altText     = Validator::cleanString($_POST['alt_text'] ?? '', 255);
    $seoTitle    = Validator::cleanString($_POST['seo_title'] ?? '', 180);
    $metaDesc    = Validator::cleanString($_POST['meta_description'] ?? '', 320);
    $focusKw     = Validator::cleanString($_POST['focus_keyword'] ?? '', 120);
    $status      = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $isFeatured  = !empty($_POST['is_featured']) ? 1 : 0;
    $order       = (int) ($_POST['display_order'] ?? 0);

    // Product FAQs pairs
    $faqQs = $_POST['faq_q'] ?? [];
    $faqAs = $_POST['faq_a'] ?? [];
    $faqsArr = [];
    for ($i = 0; $i < count($faqQs); $i++) {
        $q = Validator::cleanString($faqQs[$i] ?? '', 300);
        $a = Validator::cleanString($faqAs[$i] ?? '', 1000);
        if ($q !== '' && $a !== '') {
            $faqsArr[] = ['q' => $q, 'a' => $a];
        }
    }
    $faqsJson = json_encode($faqsArr, JSON_UNESCAPED_UNICODE);

    if ($name === '' || $shortDesc === '') {
        Helpers::setFlash('error', 'Product name and short description are required.');
    } else {
        $slug = Validator::ensureUniqueSlug('products', $slugInput !== '' ? $slugInput : $name, $id > 0 ? $id : null);
        $mainImage = $product['main_image'] ?? 'assets/images/products/passenger-elevator.svg';

        if (!empty($_FILES['main_image']) && ($_FILES['main_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::uploadImage($_FILES['main_image'], 'products', Auth::id(), $altText ?: $name);
            if ($up['success']) {
                $mainImage = $up['path'];
            } else {
                Helpers::setFlash('warning', 'Main image upload skipped: ' . $up['message']);
            }
        }

        if ($id > 0) {
            Database::execute(
                'UPDATE products SET category_id=?, name=?, slug=?, short_description=?, full_description=?, key_features=?, benefits=?, applications=?, faqs_json=?, main_image=?, alt_text=?, seo_title=?, meta_description=?, focus_keyword=?, status=?, is_featured=?, display_order=? WHERE id=?',
                [$categoryId, $name, $slug, $shortDesc, $fullDesc, $features, $benefits, $apps, $faqsJson, $mainImage, $altText, $seoTitle, $metaDesc, $focusKw, $status, $isFeatured, $order, $id]
            );
            $prodId = $id;
            Auth::logActivity(Auth::id(), 'product_updated', 'product', $prodId, 'Updated product: ' . $name);
        } else {
            $prodId = Database::insert(
                'INSERT INTO products (category_id, name, slug, short_description, full_description, key_features, benefits, applications, faqs_json, main_image, alt_text, seo_title, meta_description, focus_keyword, status, is_featured, display_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$categoryId, $name, $slug, $shortDesc, $fullDesc, $features, $benefits, $apps, $faqsJson, $mainImage, $altText, $seoTitle, $metaDesc, $focusKw, $status, $isFeatured, $order]
            );
            Auth::logActivity(Auth::id(), 'product_created', 'product', $prodId, 'Created product: ' . $name);
        }

        // Save Specifications
        $specFields = [
            'capacity'                 => Validator::cleanString($_POST['spec_capacity'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'speed'                    => Validator::cleanString($_POST['spec_speed'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'number_of_floors'         => Validator::cleanString($_POST['spec_floors'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'max_travel_height'        => Validator::cleanString($_POST['spec_height'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'cabin_dimensions'         => Validator::cleanString($_POST['spec_cabin'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'door_type'                => Validator::cleanString($_POST['spec_door'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'drive_system'             => Validator::cleanString($_POST['spec_drive'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'power_requirements'       => Validator::cleanString($_POST['spec_power'] ?? 'Contact us for specifications', 180) ?: 'Contact us for specifications',
            'available_configurations' => Validator::cleanString($_POST['spec_configs'] ?? '', 1000),
        ];

        Database::execute(
            'INSERT INTO product_specifications (product_id, capacity, speed, number_of_floors, max_travel_height, cabin_dimensions, door_type, drive_system, power_requirements, available_configurations)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE capacity=VALUES(capacity), speed=VALUES(speed), number_of_floors=VALUES(number_of_floors), max_travel_height=VALUES(max_travel_height), cabin_dimensions=VALUES(cabin_dimensions), door_type=VALUES(door_type), drive_system=VALUES(drive_system), power_requirements=VALUES(power_requirements), available_configurations=VALUES(available_configurations)',
            [
                $prodId,
                $specFields['capacity'],
                $specFields['speed'],
                $specFields['number_of_floors'],
                $specFields['max_travel_height'],
                $specFields['cabin_dimensions'],
                $specFields['door_type'],
                $specFields['drive_system'],
                $specFields['power_requirements'],
                $specFields['available_configurations'],
            ]
        );

        // Multiple additional gallery uploads
        if (!empty($_FILES['gallery_images']['name'][0])) {
            $count = count($_FILES['gallery_images']['name']);
            for ($i = 0; $i < $count; $i++) {
                $singleFile = [
                    'name'     => $_FILES['gallery_images']['name'][$i],
                    'type'     => $_FILES['gallery_images']['type'][$i],
                    'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                    'error'    => $_FILES['gallery_images']['error'][$i],
                    'size'     => $_FILES['gallery_images']['size'][$i],
                ];
                if ($singleFile['error'] === UPLOAD_ERR_OK) {
                    $up = Uploader::uploadImage($singleFile, 'products', Auth::id(), $name);
                    if ($up['success']) {
                        Database::insert(
                            'INSERT INTO product_images (product_id, image_path, alt_text, display_order) VALUES (?, ?, ?, ?)',
                            [$prodId, $up['path'], $name, $i + 1]
                        );
                    }
                }
            }
        }

        Helpers::setFlash('success', 'Product saved successfully.');
        Helpers::redirect(admin_url('products/form.php?id=' . $prodId));
    }
}

$existingFaqs = json_decode($product['faqs_json'] ?? '[]', true) ?: [];
if (empty($existingFaqs)) {
    $existingFaqs = [['q' => '', 'a' => '']];
}
?>

<div class="mb-3">
    <a href="<?= e(admin_url('products/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Products</a>
</div>

<form method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="be-admin-card card mb-4">
                <div class="card-header">Product Content</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Product Name *</label>
                            <input type="text" name="name" class="form-control" data-slug-source required value="<?= e($product['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">URL Slug</label>
                            <input type="text" name="slug" class="form-control" data-slug-target value="<?= e($product['slug'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Short Description *</label>
                            <textarea name="short_description" rows="2" class="form-control" required maxlength="500"><?= e($product['short_description'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Full Description (Safe HTML supported)</label>
                            <textarea name="full_description" rows="5" class="form-control"><?= e($product['full_description'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Key Features (one per line)</label>
                            <textarea name="key_features" rows="5" class="form-control small"><?= e($product['key_features'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Benefits (one per line)</label>
                            <textarea name="benefits" rows="5" class="form-control small"><?= e($product['benefits'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Applications (one per line)</label>
                            <textarea name="applications" rows="5" class="form-control small"><?= e($product['applications'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="be-admin-card card mb-4">
                <div class="card-header">Technical Specifications (Leave default if pending)</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-semibold">Capacity</label><input type="text" name="spec_capacity" class="form-control form-control-sm" value="<?= e($specs['capacity'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Speed</label><input type="text" name="spec_speed" class="form-control form-control-sm" value="<?= e($specs['speed'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Number of Floors</label><input type="text" name="spec_floors" class="form-control form-control-sm" value="<?= e($specs['number_of_floors'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Maximum Travel Height</label><input type="text" name="spec_height" class="form-control form-control-sm" value="<?= e($specs['max_travel_height'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Cabin Dimensions</label><input type="text" name="spec_cabin" class="form-control form-control-sm" value="<?= e($specs['cabin_dimensions'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Door Type</label><input type="text" name="spec_door" class="form-control form-control-sm" value="<?= e($specs['door_type'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Drive System</label><input type="text" name="spec_drive" class="form-control form-control-sm" value="<?= e($specs['drive_system'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Power Requirements</label><input type="text" name="spec_power" class="form-control form-control-sm" value="<?= e($specs['power_requirements'] ?? 'Contact us for specifications') ?>"></div>
                        <div class="col-12"><label class="form-label small fw-semibold">Available Configurations</label><textarea name="spec_configs" rows="2" class="form-control form-control-sm"><?= e($specs['available_configurations'] ?? '') ?></textarea></div>
                    </div>
                </div>
            </div>

            <div class="be-admin-card card mb-4">
                <div class="card-header">Product FAQs</div>
                <div class="card-body">
                    <?php foreach ($existingFaqs as $idx => $fq): ?>
                        <div class="row g-2 mb-2">
                            <div class="col-md-5"><input type="text" name="faq_q[]" class="form-control form-control-sm" placeholder="Question" value="<?= e($fq['q'] ?? '') ?>"></div>
                            <div class="col-md-7"><input type="text" name="faq_a[]" class="form-control form-control-sm" placeholder="Answer" value="<?= e($fq['a'] ?? '') ?>"></div>
                        </div>
                    <?php endforeach; ?>
                    <div class="row g-2 mt-2">
                        <div class="col-md-5"><input type="text" name="faq_q[]" class="form-control form-control-sm" placeholder="Add another question..."></div>
                        <div class="col-md-7"><input type="text" name="faq_a[]" class="form-control form-control-sm" placeholder="Answer..."></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="be-admin-card card mb-4">
                <div class="card-header">Publishing &amp; Category</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="published" <?= ($product['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option>
                            <option value="draft" <?= ($product['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">Uncategorized</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Display Order</label>
                        <input type="number" name="display_order" class="form-control" value="<?= (int) ($product['display_order'] ?? 0) ?>">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="featProd" <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="featProd">Featured Product</label>
                    </div>
                    <button type="submit" class="btn btn-warning text-white fw-semibold w-100" style="background:#C49A50;border-color:#C49A50;">Save Product</button>
                </div>
            </div>

            <div class="be-admin-card card mb-4">
                <div class="card-header">Product Images</div>
                <div class="card-body">
                    <?php if (!empty($product['main_image'])): ?>
                        <img src="<?= e(asset($product['main_image'])) ?>" alt="" class="img-fluid rounded border mb-2">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Main Image (JPG/PNG/WebP)</label>
                        <input type="file" name="main_image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Image Alt Text</label>
                        <input type="text" name="alt_text" class="form-control form-control-sm" value="<?= e($product['alt_text'] ?? '') ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Add Gallery Images</label>
                        <input type="file" name="gallery_images[]" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" multiple>
                    </div>
                </div>
            </div>

            <div class="be-admin-card card">
                <div class="card-header">SEO Metadata</div>
                <div class="card-body">
                    <div class="mb-2"><label class="form-label small fw-semibold">SEO Title</label><input type="text" name="seo_title" class="form-control form-control-sm" value="<?= e($product['seo_title'] ?? '') ?>"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Meta Description</label><textarea name="meta_description" rows="2" class="form-control form-control-sm"><?= e($product['meta_description'] ?? '') ?></textarea></div>
                    <div><label class="form-label small fw-semibold">Focus Keyword</label><input type="text" name="focus_keyword" class="form-control form-control-sm" value="<?= e($product['focus_keyword'] ?? '') ?>"></div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php if (!empty($gallery)): ?>
<div class="be-admin-card card mt-4">
    <div class="card-header">Current Product Gallery Images</div>
    <div class="card-body">
        <div class="row g-3">
            <?php foreach ($gallery as $gi): ?>
                <div class="col-6 col-md-3 col-lg-2 text-center">
                    <img src="<?= e(asset($gi['image_path'])) ?>" class="img-fluid rounded border mb-2" style="aspect-ratio:4/3;object-fit:cover;">
                    <form method="post">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="delete_gallery_img">
                        <input type="hidden" name="img_id" value="<?= (int) $gi['id'] ?>">
                        <button type="submit" class="btn btn-xs btn-outline-danger btn-sm">Remove</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
