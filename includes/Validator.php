<?php
declare(strict_types=1);

class Validator
{
    public static function cleanString(?string $value, int $maxLength = 500): string
    {
        $val = trim((string) $value);
        $val = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $val) ?? '';
        if ($maxLength > 0 && mb_strlen($val, 'UTF-8') > $maxLength) {
            $val = mb_substr($val, 0, $maxLength, 'UTF-8');
        }
        return $val;
    }

    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 150;
    }

    public static function isValidPhone(string $phone): bool
    {
        $digits = preg_replace('/[^0-9+]/', '', $phone) ?? '';
        $numericOnly = preg_replace('/[^0-9]/', '', $phone) ?? '';
        return strlen($numericOnly) >= 10 && strlen($numericOnly) <= 15 && preg_match('/^[0-9+\-\s()]{10,20}$/', $phone) === 1;
    }

    public static function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $text = preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '';
        $text = trim($text, '-');
        return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(3));
    }

    public static function isValidUrlOrPath(string $url): bool
    {
        if ($url === '' || $url === '#') {
            return true;
        }
        if (str_starts_with($url, '/') || !str_contains($url, ':')) {
            return !preg_match('/^\s*javascript:/i', $url);
        }
        $parsed = parse_url($url);
        if (!$parsed || empty($parsed['scheme'])) {
            return false;
        }
        return in_array(strtolower($parsed['scheme']), ['http', 'https', 'mailto', 'tel'], true);
    }

    /**
     * Sanitize CMS HTML content while preserving safe formatting tags.
     */
    public static function sanitizeHtml(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // Remove dangerous tags completely including inner content
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|button|textarea|select|meta|link|base)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|button|meta|link|base)\b[^>]*/?>#is', '', $html) ?? '';

        $allowedTags = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><h5><h6><a><blockquote><hr><table><thead><tbody><tr><th><td><span><div>';
        $html = strip_tags($html, $allowedTags);

        // Strip inline event handlers (on*) and javascript:/data: URIs in href/src
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/\s+style\s*=\s*(?:"[^"]*expression\([^"]*"|\'[^\']*expression\([^\']*\')/i', '', $html) ?? '';
        $html = preg_replace('/(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data):.*?\2/i', '$1="#"', $html) ?? '';

        return $html;
    }

    public static function ensureUniqueSlug(string $table, string $slug, ?int $excludeId = null): string
    {
        $allowedTables = ['products', 'product_categories', 'services', 'industries', 'projects', 'blogs', 'blog_categories', 'pages'];
        if (!in_array($table, $allowedTables, true)) {
            throw new InvalidArgumentException('Invalid table for slug uniqueness.');
        }

        $base = self::slugify($slug);
        $candidate = $base;
        $counter = 2;

        while (true) {
            if ($excludeId !== null) {
                $exists = Database::fetchColumn(
                    "SELECT COUNT(*) FROM `{$table}` WHERE slug = ? AND id != ?",
                    [$candidate, $excludeId]
                );
            } else {
                $exists = Database::fetchColumn(
                    "SELECT COUNT(*) FROM `{$table}` WHERE slug = ?",
                    [$candidate]
                );
            }
            if ((int) $exists === 0) {
                return $candidate;
            }
            $candidate = $base . '-' . $counter;
            $counter++;
        }
    }
}
