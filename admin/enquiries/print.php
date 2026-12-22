<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
Auth::requirePermission('manage_enquiries');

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
    exit('Enquiry not found.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Print Enquiry <?= e($enquiry['reference_id']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container" style="max-width: 800px;">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
        <div>
            <h1 class="h4 mb-0">Brothers Elevator — Enquiry Summary</h1>
            <small class="text-muted">Nashik, Maharashtra, India</small>
        </div>
        <div class="text-end">
            <div class="fw-bold"><?= e($enquiry['reference_id']) ?></div>
            <small class="text-muted"><?= e(Helpers::formatDate($enquiry['created_at'], 'd M Y H:i')) ?></small>
        </div>
    </div>

    <table class="table table-bordered small">
        <tbody>
            <tr><th style="width:30%;">Customer Name</th><td><?= e($enquiry['full_name']) ?></td></tr>
            <tr><th>Mobile</th><td><?= e($enquiry['mobile']) ?></td></tr>
            <tr><th>Email</th><td><?= e($enquiry['email']) ?></td></tr>
            <tr><th>Company / Society</th><td><?= e($enquiry['company_name'] ?: '—') ?></td></tr>
            <tr><th>City</th><td><?= e($enquiry['city']) ?></td></tr>
            <tr><th>Product</th><td><?= e($enquiry['product_name'] ?: '—') ?></td></tr>
            <tr><th>Service</th><td><?= e($enquiry['service_name'] ?: '—') ?></td></tr>
            <tr><th>Building Type</th><td><?= e($enquiry['building_type'] ?: '—') ?></td></tr>
            <tr><th>Floors</th><td><?= e($enquiry['number_of_floors'] ?: '—') ?></td></tr>
            <tr><th>Status</th><td><?= e($enquiry['status']) ?></td></tr>
            <tr><th>Assigned To</th><td><?= e($enquiry['assigned_name'] ?: 'Unassigned') ?></td></tr>
            <tr><th>Message</th><td><?= nl2br(e($enquiry['message'])) ?></td></tr>
        </tbody>
    </table>

    <button onclick="window.print()" class="btn btn-primary d-print-none">Print</button>
</div>
</body>
</html>
