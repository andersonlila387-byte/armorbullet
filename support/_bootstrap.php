<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/ab_alert.php';
require_once dirname(__DIR__) . '/includes/ab_theme.php';
require_once dirname(__DIR__) . '/includes/fonts.php';
require_once dirname(__DIR__) . '/includes/rbac.php';
require_once dirname(__DIR__) . '/includes/activity_log.php';
require_once dirname(__DIR__) . '/includes/security.php';

$config = ab_config();
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Own session name/cookie — deliberately separate from the main site and
    // from /admin/, since support/ is meant to be deployable on its own
    // subdomain (e.g. support.armorbullet.host) with its own login.
    session_name(($config['session_name'] ?? 'ab_host_sess') . '_support');
    session_start();
}

// support/ is deployed as its own subdomain docroot (e.g. support.armorbullet.host),
// separate from the main site and from /admin/. Assets and "back to site" links
// must therefore be absolute URLs to the main app, not "../" relative paths.
if (!function_exists('ab_base_path')) {
    function ab_base_path(): string
    {
        return rtrim((string) (ab_config()['app_url'] ?? ''), '/');
    }
}

function ab_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function ab_require_admin(): void
{
    if (!ab_admin_logged_in()) {
        header('Location: login');
        exit;
    }
}

function ab_current_admin_id(): int
{
    return (int) ($_SESSION['admin_id'] ?? 0);
}

function ab_current_admin_name(): string
{
    return (string) ($_SESSION['admin_name'] ?? 'Agent');
}

function ab_csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function ab_csrf_check(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

function ab_h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function ab_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function ab_take_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}
