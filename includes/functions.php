<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return Helpers::e($value);
}

function url(string $path = ''): string
{
    return Helpers::url($path);
}

function asset(string $path): string
{
    return Helpers::asset($path);
}

function admin_url(string $path = ''): string
{
    return Helpers::adminUrl($path);
}

function current_path_slug(): string
{
    $script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');
    return $script;
}
