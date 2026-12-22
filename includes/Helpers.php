<?php
declare(strict_types=1);

class Helpers
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function url(string $path = ''): string
    {
        $path = ltrim($path, '/');
        $base = rtrim(BASE_URL, '/');
        if ($path === '') {
            return $base !== '' ? $base . '/' : '/';
        }

        if (!CLEAN_URLS) {
            $map = [
                'about-us' => 'about-us.php',
                'products' => 'products.php',
                'services' => 'services.php',
                'industries' => 'industries.php',
                'projects' => 'projects.php',
                'gallery' => 'gallery.php',
                'blog' => 'blog.php',
                'contact-us' => 'contact-us.php',
                'request-quote' => 'request-quote.php',
                'privacy-policy' => 'privacy-policy.php',
                'terms-and-conditions' => 'terms-and-conditions.php',
                'sitemap.xml' => 'sitemap.php',
            ];
            if (isset($map[$path])) {
                $path = $map[$path];
            } elseif (preg_match('#^(products|services|projects|blog)/([a-zA-Z0-9_-]+)$#', $path, $m)) {
                $detailMap = [
                    'products' => 'product-details.php',
                    'services' => 'service-details.php',
                    'projects' => 'project-details.php',
                    'blog'     => 'blog-details.php',
                ];
                $path = $detailMap[$m[1]] . '?slug=' . urlencode($m[2]);
            }
        }

        return ($base !== '' ? $base : '') . '/' . $path;
    }

    public static function asset(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $path = ltrim($path, '/');
        $base = rtrim(BASE_URL, '/');
        return ($base !== '' ? $base : '') . '/' . $path;
    }

    public static function adminUrl(string $path = ''): string
    {
        $path = ltrim($path, '/');
        $base = rtrim(BASE_URL, '/');
        return ($base !== '' ? $base : '') . '/admin/' . $path;
    }

    public static function redirect(string $url): never
    {
        if (!headers_sent()) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Location: ' . $url);
            exit;
        }

        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<script>window.location.replace(' . json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ');</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $safeUrl . '"></noscript>';
        exit;
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function getFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($flashes) ? $flashes : [];
    }

    public static function encryptSecret(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }
        $key = hash('sha256', APP_KEY, true);
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            return '';
        }
        return base64_encode($iv . $cipher);
    }

    public static function decryptSecret(?string $encoded): string
    {
        if ($encoded === null || $encoded === '') {
            return '';
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= 16) {
            return '';
        }
        $key = hash('sha256', APP_KEY, true);
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $plain === false ? '' : $plain;
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public static function linesToArray(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        return array_values(array_filter(array_map('trim', $lines), static fn($l) => $l !== ''));
    }

    public static function formatDate(?string $dateStr, string $format = 'd M Y'): string
    {
        if (empty($dateStr)) {
            return '—';
        }
        $ts = strtotime($dateStr);
        return $ts ? date($format, $ts) : '—';
    }

    public static function paginate(int $total, int $perPage, int $currentPage): array
    {
        $totalPages = max(1, (int) ceil($total / max(1, $perPage)));
        $currentPage = max(1, min($currentPage, $totalPages));
        $offset = ($currentPage - 1) * $perPage;
        return [
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $currentPage,
            'total_pages'  => $totalPages,
            'offset'       => $offset,
        ];
    }

    public static function generateReferenceId(): string
    {
        return 'BE-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    }
}
