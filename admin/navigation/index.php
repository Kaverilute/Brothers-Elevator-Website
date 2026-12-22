<?php
declare(strict_types=1);

$adminPageTitle = 'Navigation Menu Manager';
$activeAdminNav = 'navigation';
$requiredPermission = 'manage_navigation';
require_once __DIR__ . '/../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_item') {
        $menuId = (int) ($_POST['menu_id'] ?? 1);
        $label = Validator::cleanString($_POST['label'] ?? '', 100);
        $urlIn = Validator::cleanString($_POST['url'] ?? '', 255);
        $order = (int) ($_POST['display_order'] ?? 0);
        if ($label !== '' && Validator::isValidUrlOrPath($urlIn)) {
            Database::insert('INSERT INTO navigation_items (menu_id, label, url, display_order, is_active) VALUES (?, ?, ?, ?, 1)', [$menuId, $label, $urlIn, $order]);
            Helpers::setFlash('success', 'Navigation item added.');
        }
    } elseif ($action === 'update_item') {
        $iid = (int) ($_POST['id'] ?? 0);
        $label = Validator::cleanString($_POST['label'] ?? '', 100);
        $urlIn = Validator::cleanString($_POST['url'] ?? '', 255);
        $order = (int) ($_POST['display_order'] ?? 0);
        $active = !empty($_POST['is_active']) ? 1 : 0;
        if ($iid > 0 && $label !== '' && Validator::isValidUrlOrPath($urlIn)) {
            Database::execute('UPDATE navigation_items SET label=?, url=?, display_order=?, is_active=? WHERE id=?', [$label, $urlIn, $order, $active, $iid]);
            Helpers::setFlash('success', 'Navigation item updated.');
        }
    } elseif ($action === 'delete_item') {
        Database::execute('DELETE FROM navigation_items WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        Helpers::setFlash('success', 'Navigation item deleted.');
    }
    Helpers::redirect(admin_url('navigation/index.php'));
}

$menus = Database::fetchAll('SELECT * FROM navigation_menus ORDER BY id ASC');
$itemsByMenu = [];
foreach ($menus as $m) {
    $itemsByMenu[$m['id']] = Database::fetchAll('SELECT * FROM navigation_items WHERE menu_id = ? ORDER BY display_order ASC, id ASC', [(int) $m['id']]);
}
?>
<div class="be-admin-card card p-4 mb-4">
    <h2 class="h6 mb-3">Add Menu Link</h2>
    <form method="post" class="row g-2 align-items-end">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="add_item">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Menu Location</label>
            <select name="menu_id" class="form-select form-select-sm">
                <?php foreach ($menus as $m): ?><option value="<?= (int) $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Label</label><input type="text" name="label" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Slug / URL</label><input type="text" name="url" class="form-control form-control-sm" placeholder="e.g. products"></div>
        <div class="col-md-1"><label class="form-label small fw-semibold">Order</label><input type="number" name="display_order" class="form-control form-control-sm" value="10"></div>
        <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100" style="background:#142D46;">Add Link</button></div>
    </form>
</div>

<?php foreach ($menus as $m): ?>
<div class="be-admin-card card mb-4">
    <div class="card-header"><?= e($m['name']) ?> (<?= e($m['location']) ?>)</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light"><tr><th>Label</th><th>URL / Slug</th><th>Order</th><th>Active</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($itemsByMenu[$m['id']] as $it): ?>
                <tr>
                    <form method="post">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="update_item">
                        <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                        <td><input type="text" name="label" class="form-control form-control-sm" value="<?= e($it['label']) ?>" required></td>
                        <td><input type="text" name="url" class="form-control form-control-sm" value="<?= e($it['url']) ?>"></td>
                        <td style="width:90px;"><input type="number" name="display_order" class="form-control form-control-sm" value="<?= (int) $it['display_order'] ?>"></td>
                        <td><input type="checkbox" name="is_active" value="1" class="form-check-input" <?= (int) $it['is_active'] === 1 ? 'checked' : '' ?>></td>
                        <td>
                            <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                            <form method="post" class="d-inline" onsubmit="return confirm('Remove menu item?');">
                                <?= Csrf::field() ?><input type="hidden" name="action" value="delete_item"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
