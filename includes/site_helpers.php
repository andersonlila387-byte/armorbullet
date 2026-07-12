<?php
/**
 * Shared nav helpers for multi-page chrome.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (!function_exists('ab_base_path')) {
    function ab_base_path(): string
    {
        // Derived from config so this works both locally (app_url includes the
        // /hosting subfolder under XAMPP) and in production (app_url is just
        // the domain root, no subfolder).
        return rtrim((string) (ab_config()['app_url'] ?? ''), '/');
    }
}

/** Current page key: home | pricing | other */
function ab_current_page(): string
{
    return $GLOBALS['ab_current_page'] ?? 'home';
}

/**
 * Section anchor — on home use #id, on other pages use /hosting/#id
 */
function ab_section(string $id): string
{
    $id = ltrim($id, '#');
    if (ab_current_page() === 'home') {
        return '#' . $id;
    }
    return rtrim(ab_base_path(), '/') . '/#' . $id;
}

function ab_page(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = rtrim(ab_base_path(), '/');
    if ($path === '' || $path === 'index') {
        return $base . '/';
    }
    if (str_ends_with($path, '.php')) {
        $path = substr($path, 0, -4);
    }
    return $base . '/' . $path;
}

function ab_nav_active(string $page): string
{
    return ab_current_page() === $page
        ? 'text-olive-600 dark:text-olive-300'
        : 'hover:text-olive-600 dark:hover:text-olive-300';
}
