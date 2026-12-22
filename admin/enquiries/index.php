<?php
declare(strict_types=1);

$adminPageTitle = 'Enquiries & Lead Management';
$activeAdminNav = 'enquiries';
$requiredPermission = 'manage_enquiries';
require_once __DIR__ . '/../includes/header.php';

$search = Validator::cleanString($_GET['q'] ?? '', 120);
$statusFilter = Validator::cleanString($_GET['status'] ?? '', 40);
$productFilter = (int) ($_GET['product_id'] ?? 0);
$dateFrom = Validator::cleanString($_GET['date_from'] ?? '', 20);
$dateTo = Validator::cleanString($_GET['date_to'] ?? '', 20);
$pageNum = max(1, (int) ($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = '(e.full_name LIKE ? OR e.reference_id LIKE ? OR e.mobile LIKE ? OR e.email LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($statusFilter !== '' && in_array($statusFilter, ENQUIRY_STATUSES, true)) {
    $where[] = 'e.status = ?';
    $params[] = $statusFilter;
}
if ($productFilter > 0) {
    $where[] = 'e.product_id = ?';
    $params[] = $productFilter;
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = 'DATE(e.created_at) >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = 'DATE(e.created_at) <= ?';
    $params[] = $dateTo;
}

$whereSql = implode(' AND ', $where);
$totalFiltered = (int) Database::fetchColumn("SELECT COUNT(*) FROM enquiries e WHERE {$whereSql}", $params);
$pager = Helpers::paginate($totalFiltered, 20, $pageNum);

$enquiries = Database::fetchAll(
    "SELECT e.*, p.name AS product_name, s.name AS service_name, u.full_name AS assigned_name
     FROM enquiries e
     LEFT JOIN products p ON p.id = e.product_id
     LEFT JOIN services s ON s.id = e.service_id
     LEFT JOIN admin_users u ON u.id = e.assigned_to
     WHERE {$whereSql}
     ORDER BY e.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}",
    $params
);

$products = Database::fetchAll('SELECT id, name FROM products ORDER BY name ASC');

// Summary Counts
$counts = [
    'total'     => (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries'),
    'new'       => (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status = "New"'),
    'contacted' => (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status = "Contacted"'),
    'followup'  => (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status = "Follow-up"'),
    'converted' => (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status = "Converted"'),
    'closed'    => (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status = "Closed"'),
];

$exportQuery = http_build_query(array_filter([
    'q'          => $search,
    'status'     => $statusFilter,
    'product_id' => $productFilter ?: '',
    'date_from'  => $dateFrom,
    'date_to'    => $dateTo,
]));
?>

<div class="row g-2 mb-4">
    <div class="col-6 col-md-4 col-xl-2"><div class="be-stat-card p-3"><div class="small text-muted">Total</div><div class="h4 mb-0 fw-bold"><?= $counts['total'] ?></div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="be-stat-card p-3"><div class="small text-primary">New</div><div class="h4 mb-0 fw-bold"><?= $counts['new'] ?></div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="be-stat-card p-3"><div class="small text-info">Contacted</div><div class="h4 mb-0 fw-bold"><?= $counts['contacted'] ?></div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="be-stat-card p-3"><div class="small text-warning">Follow-up Pending</div><div class="h4 mb-0 fw-bold"><?= $counts['followup'] ?></div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="be-stat-card p-3"><div class="small text-success">Converted</div><div class="h4 mb-0 fw-bold"><?= $counts['converted'] ?></div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="be-stat-card p-3"><div class="small text-secondary">Closed</div><div class="h4 mb-0 fw-bold"><?= $counts['closed'] ?></div></div></div>
</div>

<div class="be-admin-card card mb-4">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search Customer / Ref ID</label>
                <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Name, Ref ID, Mobile...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Product</label>
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">All Products</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $productFilter === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <?php foreach (ENQUIRY_STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">From Date</label>
                <input type="date" name="date_from" value="<?= e($dateFrom) ?>" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">To Date</label>
                <input type="date" name="date_to" value="<?= e($dateTo) ?>" class="form-control form-control-sm">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100" style="background:#142D46;">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="be-admin-card card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Enquiries (<?= $totalFiltered ?>)</span>
        <div class="d-flex gap-2">
            <?php if (Auth::hasPermission('export_enquiries')): ?>
                <a href="<?= e(admin_url('enquiries/export.php' . ($exportQuery ? '?' . $exportQuery : ''))) ?>" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-filetype-csv me-1"></i>Export CSV
                </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Ref ID</th>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Product / Service</th>
                    <th>Status</th>
                    <th>Assigned</th>
                    <th>Follow-up</th>
                    <th>Received</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($enquiries)): ?>
                <?php foreach ($enquiries as $row): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($row['reference_id']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($row['full_name']) ?></div>
                            <div class="text-muted"><?= e($row['city']) ?><?= $row['company_name'] ? ' • ' . e($row['company_name']) : '' ?></div>
                        </td>
                        <td>
                            <div><?= e($row['mobile']) ?></div>
                            <div class="text-muted"><?= e($row['email']) ?></div>
                        </td>
                        <td>
                            <div><?= e($row['product_name'] ?: '—') ?></div>
                            <div class="text-muted"><?= e($row['service_name'] ?: ucfirst($row['enquiry_type'])) ?></div>
                        </td>
                        <td><span class="badge bg-secondary"><?= e($row['status']) ?></span></td>
                        <td><?= e($row['assigned_name'] ?: 'Unassigned') ?></td>
                        <td><?= e($row['follow_up_date'] ? Helpers::formatDate($row['follow_up_date']) : '—') ?></td>
                        <td><?= e(Helpers::formatDate($row['created_at'], 'd M Y H:i')) ?></td>
                        <td>
                            <a href="<?= e(admin_url('enquiries/view.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-outline-primary">Manage</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No enquiries found matching your criteria.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pager['total_pages'] > 1): ?>
        <div class="card-footer bg-white">
            <ul class="pagination pagination-sm mb-0 justify-content-end">
                <?php for ($i = 1; $i <= $pager['total_pages']; $i++): ?>
                    <li class="page-item <?= $i === $pager['current_page'] ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&<?= e($exportQuery) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
