<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
Auth::requirePermission('manage_enquiries');

$id = (int) ($_GET['id'] ?? 0);
$path = (string) Database::fetchColumn('SELECT attachment_path FROM enquiries WHERE id = ? LIMIT 1', [$id]);
if ($path === '') {
    http_response_code(404);
    exit('No attachment found.');
}

// Strict directory traversal guard inside uploads/documents/
$baseDir = realpath(UPLOAD_PATH . '/documents');
$fullPath = realpath(ROOT_PATH . '/' . ltrim($path, '/'));
if (!$baseDir || !$fullPath || !str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
    http_response_code(404);
    exit('File unavailable.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;
