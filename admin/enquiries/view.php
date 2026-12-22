<?php
declare(strict_types=1);

$adminPageTitle = 'Enquiry Details';
$activeAdminNav = 'enquiries';
$requiredPermission = 'manage_enquiries';
require_once __DIR__ . '/../includes/header.php';

$id = (int) ($_GET['id'] ?? 0);
$enquiry = Database::fetch(
    'SELECT e.*, p.name AS product_name, s.name AS service_name, u.full_name AS assigned_name
     FROM enquiries e
     LEFT JOIN products p ON p.id = e.product_id
     LEFT JOIN services s ON s.id = e.service_id
     LEFT JOIN admin_users u ON u.id = e.assigned_to
     WHERE e.id = ? LIMIT 1',
    [$id]
);

if (!$enquiry) {
    Helpers::setFlash('error', 'Enquiry not found.');
    Helpers::redirect(admin_url('enquiries/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_lead') {
        $newStatus = Validator::cleanString($_POST['status'] ?? 'New', 40);
        if (!in_array($newStatus, ENQUIRY_STATUSES, true)) {
            $newStatus = $enquiry['status'];
        }
        $assignedTo = !empty($_POST['assigned_to']) && ctype_digit((string) $_POST['assigned_to']) ? (int) $_POST['assigned_to'] : null;
        $followUpDate = Validator::cleanString($_POST['follow_up_date'] ?? '', 20);
        if ($followUpDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $followUpDate)) {
            $followUpDate = null;
        }

        Database::execute(
            'UPDATE enquiries SET status = ?, assigned_to = ?, follow_up_date = ? WHERE id = ?',
            [$newStatus, $assignedTo, $followUpDate !== '' ? $followUpDate : null, $id]
        );

        Database::insert(
            'INSERT INTO enquiry_activities (enquiry_id, admin_user_id, action, details) VALUES (?, ?, "Lead Updated", ?)',
            [$id, Auth::id(), "Status: {$newStatus}" . ($followUpDate ? " | Follow-up: {$followUpDate}" : '')]
        );
        Auth::logActivity(Auth::id(), 'enquiry_updated', 'enquiry', $id, "Updated {$enquiry['reference_id']} to {$newStatus}");
        Helpers::setFlash('success', 'Enquiry status & assignment updated.');
        Helpers::redirect(admin_url('enquiries/view.php?id=' . $id));
    } elseif ($action === 'add_note') {
        $note = Validator::cleanString($_POST['note'] ?? '', 2000);
        if ($note !== '') {
            Database::insert(
                'INSERT INTO enquiry_notes (enquiry_id, admin_user_id, note) VALUES (?, ?, ?)',
                [$id, Auth::id(), $note]
            );
            Database::insert(
                'INSERT INTO enquiry_activities (enquiry_id, admin_user_id, action, details) VALUES (?, ?, "Note Added", ?)',
                [$id, Auth::id(), mb_substr($note, 0, 120)]
            );
            Helpers::setFlash('success', 'Internal note added.');
        }
        Helpers::redirect(admin_url('enquiries/view.php?id=' . $id));
    }
}

$staffUsers = Database::fetchAll('SELECT id, full_name FROM admin_users WHERE status = "active" ORDER BY full_name ASC');
$notes = Database::fetchAll(
    'SELECT n.*, u.full_name FROM enquiry_notes n LEFT JOIN admin_users u ON u.id = n.admin_user_id WHERE n.enquiry_id = ? ORDER BY n.created_at DESC',
    [$id]
);
$activities = Database::fetchAll(
    'SELECT a.*, u.full_name FROM enquiry_activities a LEFT JOIN admin_users u ON u.id = a.admin_user_id WHERE a.enquiry_id = ? ORDER BY a.created_at DESC',
    [$id]
);

$waDigits = preg_replace('/[^0-9]/', '', $enquiry['mobile']) ?? '';
if (strlen($waDigits) === 10) {
    $waDigits = '91' . $waDigits;
}
$waFollowupUrl = 'https://wa.me/' . $waDigits . '?text=' . rawurlencode("Hello {$enquiry['full_name']}, thank you for contacting Brothers Elevator (Ref: {$enquiry['reference_id']}). How can we assist you further?");
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="<?= e(admin_url('enquiries/index.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Back to Enquiries</a>
    <div class="d-flex gap-2">
        <a href="<?= e($waFollowupUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success">
            <i class="bi bi-whatsapp me-1"></i>WhatsApp Follow-up
        </a>
        <a href="<?= e(admin_url('enquiries/print.php?id=' . $id)) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-printer me-1"></i>Print Summary
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="be-admin-card card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Reference: <?= e($enquiry['reference_id']) ?></span>
                <span class="badge bg-primary"><?= e($enquiry['status']) ?></span>
            </div>
            <div class="card-body">
                <table class="table table-sm table-bordered mb-0 small">
                    <tbody>
                        <tr><th style="width:32%;">Full Name</th><td><?= e($enquiry['full_name']) ?></td></tr>
                        <tr><th>Mobile</th><td><a href="tel:<?= e($enquiry['mobile']) ?>"><?= e($enquiry['mobile']) ?></a></td></tr>
                        <tr><th>Email</th><td><a href="mailto:<?= e($enquiry['email']) ?>"><?= e($enquiry['email']) ?></a></td></tr>
                        <tr><th>Company / Society</th><td><?= e($enquiry['company_name'] ?: '—') ?></td></tr>
                        <tr><th>City</th><td><?= e($enquiry['city']) ?></td></tr>
                        <tr><th>Enquiry Type</th><td><?= e(ucfirst($enquiry['enquiry_type'])) ?> (<?= e($enquiry['requirement_type'] ?: 'Standard') ?>)</td></tr>
                        <tr><th>Product Required</th><td><?= e($enquiry['product_name'] ?: '—') ?></td></tr>
                        <tr><th>Service Required</th><td><?= e($enquiry['service_name'] ?: '—') ?></td></tr>
                        <tr><th>Building Type</th><td><?= e($enquiry['building_type'] ?: '—') ?></td></tr>
                        <tr><th>Number of Floors</th><td><?= e($enquiry['number_of_floors'] ?: '—') ?></td></tr>
                        <tr><th>Source Page</th><td><?= e($enquiry['source_page']) ?></td></tr>
                        <tr><th>Submitted At</th><td><?= e(Helpers::formatDate($enquiry['created_at'], 'd M Y, h:i A')) ?></td></tr>
                        <?php if (!empty($enquiry['attachment_path'])): ?>
                        <tr>
                            <th>Attachment</th>
                            <td>
                                <a href="<?= e(admin_url('enquiries/download.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-download me-1"></i>Download Attached Document
                                </a>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="mt-3 p-3 bg-light rounded border">
                    <div class="small fw-semibold mb-1">Customer Message:</div>
                    <div class="small"><?= nl2br(e($enquiry['message'])) ?></div>
                </div>
            </div>
        </div>

        <!-- Internal Notes -->
        <div class="be-admin-card card">
            <div class="card-header">Internal Notes (Private — Never Public)</div>
            <div class="card-body">
                <form method="post" class="mb-4">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="add_note">
                    <textarea name="note" rows="3" class="form-control form-control-sm mb-2" required placeholder="Add internal call summary, quotation note or site observation..."></textarea>
                    <button type="submit" class="btn btn-sm btn-primary" style="background:#142D46;">Add Internal Note</button>
                </form>

                <?php if (!empty($notes)): ?>
                    <?php foreach ($notes as $n): ?>
                        <div class="p-3 mb-2 rounded border bg-light small">
                            <div class="d-flex justify-content-between text-muted mb-1">
                                <strong><?= e($n['full_name'] ?: 'Staff') ?></strong>
                                <span><?= e(Helpers::formatDate($n['created_at'], 'd M Y H:i')) ?></span>
                            </div>
                            <div><?= nl2br(e($n['note'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted small mb-0">No internal notes added yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <!-- Lead Workflow Controls -->
        <div class="be-admin-card card mb-4">
            <div class="card-header">Lead Status &amp; Assignment</div>
            <div class="card-body">
                <form method="post">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="update_lead">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <?php foreach (ENQUIRY_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= $enquiry['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Assign To Staff</label>
                        <select name="assigned_to" class="form-select">
                            <option value="">Unassigned</option>
                            <?php foreach ($staffUsers as $su): ?>
                                <option value="<?= (int) $su['id'] ?>" <?= (int) $enquiry['assigned_to'] === (int) $su['id'] ? 'selected' : '' ?>><?= e($su['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Follow-up Date</label>
                        <input type="date" name="follow_up_date" value="<?= e($enquiry['follow_up_date'] ?? '') ?>" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-warning text-white w-100 fw-semibold" style="background:#C49A50;border-color:#C49A50;">Save Lead Update</button>
                </form>
            </div>
        </div>

        <!-- Lead Activity History -->
        <div class="be-admin-card card">
            <div class="card-header">Lead Activity History</div>
            <div class="card-body">
                <ul class="list-unstyled small mb-0">
                    <?php foreach ($activities as $act): ?>
                        <li class="pb-2 mb-2 border-bottom">
                            <div class="fw-semibold"><?= e($act['action']) ?></div>
                            <?php if ($act['details']): ?><div class="text-muted"><?= e($act['details']) ?></div><?php endif; ?>
                            <div class="text-muted" style="font-size:0.75rem;">
                                <?= e($act['full_name'] ?: 'System') ?> &bull; <?= e(Helpers::formatDate($act['created_at'], 'd M Y H:i')) ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
