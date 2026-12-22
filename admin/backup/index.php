<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
Auth::requirePermission('manage_backups');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'download_sql') {
    Csrf::verifyOrFail();
    $pdo = Database::getConnection();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    Auth::logActivity(Auth::id(), 'database_backup', 'database', null, 'Downloaded SQL database backup');

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="brothers-elevator-backup-' . date('Ymd-His') . '.sql"');

    echo "-- Brothers Elevator Database Backup\n";
    echo "-- Generated: " . date('c') . "\n\n";
    echo "SET FOREIGN_KEY_CHECKS = 0;\n\n";

    foreach ($tables as $table) {
        $safeTable = str_replace('`', '``', (string) $table);
        $createRow = $pdo->query("SHOW CREATE TABLE `{$safeTable}`")->fetch(PDO::FETCH_ASSOC);
        $createSql = $createRow['Create Table'] ?? '';
        echo "DROP TABLE IF EXISTS `{$safeTable}`;\n";
        echo $createSql . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `{$safeTable}`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $cols = array_map(static fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row));
            $vals = array_map(static function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote((string) $v);
            }, array_values($row));
            echo "INSERT INTO `{$safeTable}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
        }
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS = 1;\n";
    exit;
}

$adminPageTitle = 'Backup & Export';
$activeAdminNav = 'backup';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-md-6">
        <div class="be-admin-card card p-4">
            <h2 class="h5 mb-2">Full MySQL Database Backup</h2>
            <p class="small text-muted mb-4">Download a complete UTF-8MB4 SQL dump of all tables, products, enquiries, settings and content.</p>
            <form method="post">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="download_sql">
                <button type="submit" class="btn btn-primary" style="background:#142D46;">
                    <i class="bi bi-database-down me-1"></i>Download SQL Backup
                </button>
            </form>
        </div>
    </div>
    <div class="col-md-6">
        <div class="be-admin-card card p-4">
            <h2 class="h5 mb-2">Enquiries CSV Export</h2>
            <p class="small text-muted mb-4">Export all customer enquiries and quotation requests in spreadsheet-safe CSV format.</p>
            <a href="<?= e(admin_url('enquiries/export.php')) ?>" class="btn btn-outline-success">
                <i class="bi bi-filetype-csv me-1"></i>Download Enquiries CSV
            </a>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
