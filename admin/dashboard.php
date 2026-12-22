<?php
declare(strict_types=1);

$adminPageTitle = 'Dashboard';
$activeAdminNav = 'dashboard';
$requiredPermission = 'view_dashboard';
require_once __DIR__ . '/includes/header.php';

// Real database metrics
$totalEnquiries = (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries');
$newEnquiries = (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status = "New"');
$convertedLeads = (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status = "Converted"');
$pendingFollowups = (int) Database::fetchColumn('SELECT COUNT(*) FROM enquiries WHERE status IN ("Follow-up","Contacted") OR (follow_up_date IS NOT NULL AND follow_up_date >= CURDATE() AND status NOT IN ("Converted","Closed"))');
$totalProducts = (int) Database::fetchColumn('SELECT COUNT(*) FROM products');
$publishedProjects = (int) Database::fetchColumn('SELECT COUNT(*) FROM projects WHERE status = "published"');
$totalBlogs = (int) Database::fetchColumn('SELECT COUNT(*) FROM blogs');
$publishedBlogs = (int) Database::fetchColumn('SELECT COUNT(*) FROM blogs WHERE status = "published"');

$recentEnquiries = Database::fetchAll(
    'SELECT e.*, p.name AS product_name
     FROM enquiries e
     LEFT JOIN products p ON p.id = e.product_id
     ORDER BY e.created_at DESC LIMIT 8'
);

$recentActivity = Database::fetchAll(
    'SELECT a.*, u.full_name
     FROM activity_logs a
     LEFT JOIN admin_users u ON u.id = a.admin_user_id
     ORDER BY a.created_at DESC LIMIT 8'
);

// Last 6 months enquiry counts
$monthlyRows = Database::fetchAll(
    'SELECT DATE_FORMAT(created_at, "%Y-%m") AS ym, COUNT(*) AS cnt
     FROM enquiries
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY ym ORDER BY ym ASC'
);
$monthMap = [];
foreach ($monthlyRows as $mr) {
    $monthMap[$mr['ym']] = (int) $mr['cnt'];
}
$chartMonths = [];
$maxCount = 1;
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("-{$i} months");
    $ym = date('Y-m', $ts);
    $cnt = $monthMap[$ym] ?? 0;
    if ($cnt > $maxCount) {
        $maxCount = $cnt;
    }
    $chartMonths[] = ['label' => date('M Y', $ts), 'count' => $cnt];
}

$phoneIsDemo = Settings::isDemo('contact_phone');
$isoVerified = Settings::get('iso_verified', '0') === '1';
?>

<?php if ($phoneIsDemo || !$isoVerified): ?>
<div class="alert alert-warning border-0 shadow-sm d-flex align-items-start gap-3 mb-4">
    <i class="bi bi-exclamation-triangle-fill fs-4 text-warning"></i>
    <div class="small">
        <strong>Demo / Unverified Information Notice:</strong>
        <ul class="mb-0 ps-3 mt-1">
            <?php if ($phoneIsDemo): ?>
                <li>Contact/WhatsApp phone (<code><?= e(Settings::get('contact_phone')) ?></code>) is currently marked as a <strong>Demo Number</strong>. Update it under <a href="<?= e(admin_url('settings/website.php')) ?>">Website Settings</a>.</li>
            <?php endif; ?>
            <?php if (!$isoVerified): ?>
                <li>ISO certification details are pending verification. The public site shows a neutral Quality Commitment section until verified under <a href="<?= e(admin_url('settings/website.php')) ?>">Website Settings</a>.</li>
            <?php endif; ?>
            <li>Demo testimonials, draft blog guides and sample project placeholders remain unpublished by default.</li>
        </ul>
    </div>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="be-stat-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold">Total Enquiries</span>
                <i class="bi bi-inbox text-primary fs-5"></i>
            </div>
            <div class="be-stat-value"><?= $totalEnquiries ?></div>
            <div class="small text-muted"><?= $newEnquiries ?> new awaiting review</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="be-stat-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold">Converted Leads</span>
                <i class="bi bi-check2-circle text-success fs-5"></i>
            </div>
            <div class="be-stat-value"><?= $convertedLeads ?></div>
            <div class="small text-muted"><?= $pendingFollowups ?> pending follow-up</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="be-stat-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold">Products &amp; Projects</span>
                <i class="bi bi-box-seam text-warning fs-5"></i>
            </div>
            <div class="be-stat-value"><?= $totalProducts ?></div>
            <div class="small text-muted"><?= $publishedProjects ?> published projects</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="be-stat-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold">Blog Articles</span>
                <i class="bi bi-journal-text text-info fs-5"></i>
            </div>
            <div class="be-stat-value"><?= $totalBlogs ?></div>
            <div class="small text-muted"><?= $publishedBlogs ?> published / <?= $totalBlogs - $publishedBlogs ?> draft</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Monthly Enquiries Chart -->
    <div class="col-lg-5">
        <div class="be-admin-card card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Monthly Enquiry Trend (Last 6 Months)</span>
            </div>
            <div class="card-body d-flex align-items-end justify-content-between gap-2 pt-4" style="min-height: 250px;">
                <?php foreach ($chartMonths as $cm):
                    $heightPct = (int) round(($cm['count'] / $maxCount) * 100);
                ?>
                    <div class="flex-fill text-center d-flex flex-column justify-content-end h-100">
                        <div class="small fw-bold text-dark mb-1"><?= $cm['count'] ?></div>
                        <div class="mx-auto rounded-top" style="width: 34px; height: <?= max(6, $heightPct) ?>%; background: <?= $cm['count'] > 0 ? '#142D46' : '#E5E7EB' ?>;"></div>
                        <div class="text-muted mt-2" style="font-size: 0.72rem;"><?= e($cm['label']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Recent Enquiries -->
    <div class="col-lg-7">
        <div class="be-admin-card card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Enquiries</span>
                <?php if (Auth::hasPermission('manage_enquiries')): ?>
                    <a href="<?= e(admin_url('enquiries/index.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Ref ID</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($recentEnquiries)): ?>
                        <?php foreach ($recentEnquiries as $enq): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(admin_url('enquiries/view.php?id=' . (int) $enq['id'])) ?>" class="fw-semibold text-decoration-none">
                                        <?= e($enq['reference_id']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div><?= e($enq['full_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= e($enq['city']) ?></div>
                                </td>
                                <td><?= e($enq['product_name'] ?: 'General') ?></td>
                                <td><span class="badge bg-secondary"><?= e($enq['status']) ?></span></td>
                                <td><?= e(Helpers::formatDate($enq['created_at'], 'd M')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No enquiries recorded yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="be-admin-card card mt-4">
    <div class="card-header">Recent Admin Activity</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($recentActivity)): ?>
                <?php foreach ($recentActivity as $act): ?>
                    <tr>
                        <td><?= e(Helpers::formatDate($act['created_at'], 'd M Y H:i')) ?></td>
                        <td><?= e($act['full_name'] ?: 'System') ?></td>
                        <td><span class="badge bg-light text-dark border"><?= e($act['action']) ?></span></td>
                        <td><?= e($act['description']) ?></td>
                        <td class="text-muted"><?= e($act['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No recent activity logged.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
