<?php
declare(strict_types=1);

class Settings
{
    private static ?array $webSettings = null;
    private static ?array $seoSettings = null;

    public static function all(): array
    {
        if (self::$webSettings !== null) {
            return self::$webSettings;
        }

        $rows = Database::fetchAll('SELECT setting_key, setting_value, is_encrypted, is_demo FROM website_settings');
        $data = [];
        foreach ($rows as $row) {
            $val = $row['setting_value'];
            if ((int) $row['is_encrypted'] === 1 && $val !== null && $val !== '') {
                $val = Helpers::decryptSecret($val);
            }
            $data[$row['setting_key']] = $val;
        }
        self::$webSettings = $data;
        return self::$webSettings;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return isset($all[$key]) && $all[$key] !== null ? (string) $all[$key] : $default;
    }

    public static function isDemo(string $key): bool
    {
        $val = Database::fetchColumn('SELECT is_demo FROM website_settings WHERE setting_key = ?', [$key]);
        return (int) $val === 1;
    }

    public static function set(string $key, ?string $value, string $group = 'general', bool $encrypt = false, bool $isDemo = false): void
    {
        $stored = $encrypt && $value !== null && $value !== '' ? Helpers::encryptSecret($value) : $value;
        Database::execute(
            'INSERT INTO website_settings (setting_key, setting_value, setting_group, is_encrypted, is_demo)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), is_encrypted = VALUES(is_encrypted), is_demo = VALUES(is_demo)',
            [$key, $stored, $group, $encrypt ? 1 : 0, $isDemo ? 1 : 0]
        );
        self::$webSettings = null;
    }

    public static function seoAll(): array
    {
        if (self::$seoSettings !== null) {
            return self::$seoSettings;
        }
        $rows = Database::fetchAll('SELECT setting_key, setting_value FROM seo_settings');
        $data = [];
        foreach ($rows as $row) {
            $data[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        self::$seoSettings = $data;
        return self::$seoSettings;
    }

    public static function seo(string $key, string $default = ''): string
    {
        $all = self::seoAll();
        return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function setSeo(string $key, ?string $value): void
    {
        Database::execute(
            'INSERT INTO seo_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            [$key, $value ?? '']
        );
        self::$seoSettings = null;
    }

    public static function whatsappUrl(?string $customMessage = null): string
    {
        $rawNumber = preg_replace('/[^0-9]/', '', self::get('whatsapp_number', '918600000000')) ?? '918600000000';
        $message = $customMessage ?? 'Hello Brothers Elevator, I would like to know more about your elevator solutions.';
        return 'https://wa.me/' . $rawNumber . '?text=' . rawurlencode($message);
    }

    public static function telHref(): string
    {
        $phone = self::get('contact_phone', '+91 8600000000');
        $clean = preg_replace('/[^0-9+]/', '', $phone) ?? '';
        return 'tel:' . $clean;
    }
}
