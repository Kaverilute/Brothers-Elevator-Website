<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
Auth::requirePermission('export_enquiries');

$search = Validator::cleanString($_GET['q'] ?? '', 120);
$statusFilter = Validator::cleanString($_GET['status'] ?? '', 40);
$productFilter = (int) ($_GET['product_id'] ?? 0);
$dateFrom = Validator::cleanString($_GET['date_from'] ?? '', 20);
$dateTo = Validator::cleanString($_GET['date_to'] ?? '', 20);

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

$rows = Database::fetchAll(
    'SELECT e.reference_id, e.full_name, e.mobile, e.email, e.company_name, e.city,
            p.name AS product_name, s.name AS service_name, e.building_type, e.number_of_floors,
            e.requirement_type, e.status, e.follow_up_date, e.message, e.created_at
     FROM enquiries e
     LEFT JOIN products p ON p.id = e.product_id
     LEFT JOIN services s ON s.id = e.service_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY e.created_at DESC',
    $params
);

Auth::logActivity(Auth::id(), 'enquiries_exported', 'enquiry', null, 'Exported ' . count($rows) . ' enquiries to CSV');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="brothers-elevator-enquiries-' . date('Ymd-His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Reference ID', 'Full Name', 'Mobile', 'Email', 'Company', 'City', 'Product', 'Service', 'Building Type', 'Floors', 'Requirement', 'Status', 'Follow-up Date', 'Message', 'Created At']);

// Guard against CSV spreadsheet formula injection (=, +, -, @)
$safeCsvCell = static function (?string $v): string {
    $s = (string) ($v ?? '');
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $s;
    }
    return $s;
};

foreach ($rows as $r) {
    fputcsv($out, array_map($safeCsvCell, [
        $r['reference_id'],
        $r['full_name'],
        $r['mobile'],
        $r['email'],
        $r['company_name'],
        $r['city'],
        $r['product_name'],
        $r['service_name'],
        $r['building_type'],
        $r['number_of_floors'],
        $r['requirement_type'],
        $r['status'],
        $r['follow_up_date'],
        $r['message'],
        $r['created_at'],
    ]));
}
fclose($out);
exit;
