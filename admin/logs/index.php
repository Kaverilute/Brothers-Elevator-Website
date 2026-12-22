<?php
declare(strict_types=1);

$adminPageTitle = 'Activity Logs';
$activeAdminNav = 'logs';
$requiredPermission = 'view_logs';
require_once __DIR__ . '/../includes/header.php';

$pageNum = max(1, (int) ($_GET['page'] ?? 1));
$total = (int) Database::fetchColumn('SELECT COUNT(*) FROM activity_logs');
$pager = Helpers::paginate($total, 30, $pageNum);

$logs = Database::fetchAll(
    "SELECT a.*, u.full_name, u.username
     FROM activity_logs a
     LEFT JOIN admin_users u ON u.id = a.admin_user_id
     ORDER BY a.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}"
);
?>
<div class="be-admin-card card">
    <div class="card-header">System &amp; Admin Audit Trail (<?= $total ?>)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light"><tr><th>Timestamp</th><th>User</th><th>Action</th><th>Entity</th><th>Description</th><th>IP Address</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= e(Helpers::formatDate($l['created_at'], 'd M Y H:i:s')) ?></td>
                    <td><?= e($l['full_name'] ? $l['full_name'] . ' (' . $l['username'] . ')' : 'System') ?></td>
                    <td><span class="badge bg-light text-dark border"><?= e($l['action']) ?></span></td>
                    <td><?= e($l['entity_type'] ? $l['entity_type'] . ($l['entity_id'] ? ' #' . $l['entity_id'] : '') : '—') ?></td>
                    <td><?= e($l['description']) ?></td>
                    <td class="text-muted"><?= e($l['ip_address']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pager['total_pages'] > 1): ?>
        <div class="card-footer bg-white">
            <ul class="pagination pagination-sm mb-0 justify-content-end">
                <?php for ($i = 1; $i <= $pager['total_pages']; $i++): ?>
                    <li class="page-item <?= $i === $pager['current_page'] ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
                <?php endfor; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
