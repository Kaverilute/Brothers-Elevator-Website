<?php
declare(strict_types=1);

class Uploader
{
    public static function uploadImage(array $file, string $subFolder = 'gallery', ?int $adminUserId = null, ?string $altText = null): array
    {
        $allowedFolders = ['products', 'projects', 'gallery', 'blogs', 'logos'];
        if (!in_array($subFolder, $allowedFolders, true)) {
            return ['success' => false, 'message' => 'Invalid upload folder.'];
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE))];
        }

        if (($file['size'] ?? 0) > MAX_IMAGE_SIZE || ($file['size'] ?? 0) <= 0) {
            return ['success' => false, 'message' => 'Image file must be between 1 byte and 5 MB.'];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if (!is_uploaded_file($tmpPath)) {
            return ['success' => false, 'message' => 'Invalid uploaded file source.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        if (!isset(ALLOWED_IMAGE_MIMES[$mime])) {
            return ['success' => false, 'message' => 'Unsupported image type. Allowed: JPG, PNG, WebP.'];
        }

        $ext = ALLOWED_IMAGE_MIMES[$mime];
        $targetDir = UPLOAD_PATH . '/' . $subFolder;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            return ['success' => false, 'message' => 'Unable to prepare upload directory.'];
        }

        $filename = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['success' => false, 'message' => 'Failed to save uploaded image.'];
        }

        $relPath = 'uploads/' . $subFolder . '/' . $filename;

        // Register in media_library
        try {
            Database::insert(
                'INSERT INTO media_library (file_name, file_path, mime_type, file_size, alt_text, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [Validator::cleanString($file['name'] ?? $filename, 255), $relPath, $mime, (int) $file['size'], $altText, $adminUserId]
            );
        } catch (Throwable $e) {
            error_log('Media library insert warning: ' . $e->getMessage());
        }

        return ['success' => true, 'path' => $relPath, 'mime' => $mime];
    }

    public static function uploadDocument(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE))];
        }

        if (($file['size'] ?? 0) > MAX_DOCUMENT_SIZE || ($file['size'] ?? 0) <= 0) {
            return ['success' => false, 'message' => 'Attachment must be smaller than 10 MB.'];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if (!is_uploaded_file($tmpPath)) {
            return ['success' => false, 'message' => 'Invalid uploaded file source.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        if (!isset(ALLOWED_DOC_MIMES[$mime])) {
            return ['success' => false, 'message' => 'Unsupported attachment type. Allowed: PDF, JPG, PNG.'];
        }

        $ext = ALLOWED_DOC_MIMES[$mime];
        $targetDir = UPLOAD_PATH . '/documents';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            return ['success' => false, 'message' => 'Unable to prepare documents directory.'];
        }

        $filename = 'doc_' . date('YmdHis') . '_' . bin2hex(random_bytes(10)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['success' => false, 'message' => 'Failed to save document attachment.'];
        }

        return ['success' => true, 'path' => 'uploads/documents/' . $filename, 'mime' => $mime];
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds maximum allowed size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            default => 'File upload failed with error code ' . $code . '.',
        };
    }
}
