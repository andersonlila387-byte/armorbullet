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
    session_name($config['session_name'] ?? 'ab_host_sess');
    session_start();
}

// admin/ is deployed as its own subdomain docroot (e.g. admin.armorbullet.host),
// separate from the main site's document root. Assets, "back to site" links, etc.
// must therefore be absolute URLs to the main app, not "../" relative paths.
// PHP includes below still work via filesystem paths regardless of the web docroot.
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
    return (string) ($_SESSION['admin_name'] ?? 'Admin');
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

function ab_slugify(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'plan';
}

/**
 * Sidebar nav — flat items and collapsible groups (children), same shape as
 * the customer account panel's nav.
 */
function ab_admin_nav(): array
{
    return [
        ['id' => 'index', 'label' => 'Dashboard', 'icon' => '⌂', 'href' => 'index'],
        ['id' => 'customers', 'label' => 'Customers', 'icon' => '☰', 'href' => 'customers'],
        [
            'id' => 'hosting', 'label' => 'Hosting', 'icon' => '▣',
            'children' => [
                ['id' => 'hosting', 'label' => 'Hosting accounts', 'href' => 'hosting'],
                ['id' => 'domains', 'label' => 'Domains', 'href' => 'domains'],
                ['id' => 'dns', 'label' => 'DNS manager', 'href' => 'dns'],
                ['id' => 'email-accounts', 'label' => 'Email accounts', 'href' => 'email-accounts'],
                ['id' => 'services', 'label' => 'All services', 'href' => 'services'],
            ],
        ],
        [
            'id' => 'website', 'label' => 'Websites', 'icon' => '🌐',
            'children' => [
                ['id' => 'website-php', 'label' => 'PHP', 'href' => 'websites?stack=php'],
                ['id' => 'website-wordpress', 'label' => 'WordPress', 'href' => 'websites?stack=wordpress'],
                ['id' => 'website-nodejs', 'label' => 'Node.js', 'href' => 'websites?stack=nodejs'],
                ['id' => 'website-python', 'label' => 'Python', 'href' => 'websites?stack=python'],
                ['id' => 'website-golang', 'label' => 'Go', 'href' => 'websites?stack=golang'],
            ],
        ],
        [
            'id' => 'billing', 'label' => 'Billing', 'icon' => '◈',
            'children' => [
                ['id' => 'orders', 'label' => 'Orders', 'href' => 'orders'],
                ['id' => 'invoices', 'label' => 'Invoices', 'href' => 'invoices'],
                ['id' => 'refunds', 'label' => 'Refunds', 'href' => 'refunds'],
                ['id' => 'promo-codes', 'label' => 'Promo codes', 'href' => 'promo-codes'],
                ['id' => 'plans', 'label' => 'Plans', 'href' => 'plans'],
            ],
        ],
        ['id' => 'reports', 'label' => 'Reports', 'icon' => '📈', 'href' => 'reports'],
        [
            'id' => 'communication', 'label' => 'Communication', 'icon' => '✉',
            'children' => [
                ['id' => 'comm-announcements', 'label' => 'Announcements', 'href' => 'comm-announcements'],
                ['id' => 'comm-campaigns', 'label' => 'Email campaigns', 'href' => 'comm-campaigns'],
                ['id' => 'comm-notifications', 'label' => 'Notifications', 'href' => 'comm-notifications'],
                ['id' => 'comm-chat', 'label' => 'Live chat', 'href' => 'comm-chat'],
            ],
        ],
        [
            'id' => 'admins', 'label' => 'Admins', 'icon' => '🛡',
            'children' => [
                ['id' => 'admins', 'label' => 'Admin users', 'href' => 'admins'],
                ['id' => 'roles', 'label' => 'Roles & permissions', 'href' => 'roles'],
            ],
        ],
        [
            'id' => 'system', 'label' => 'System', 'icon' => '⚙',
            'children' => [
                ['id' => 'system-general', 'label' => 'General settings', 'href' => 'system-general'],
                ['id' => 'system-company', 'label' => 'Company information', 'href' => 'system-company'],
                ['id' => 'system-payment', 'label' => 'Payment gateways', 'href' => 'system-payment'],
                ['id' => 'system-smtp', 'label' => 'SMTP / Email', 'href' => 'system-smtp'],
                ['id' => 'system-branding', 'label' => 'Branding', 'href' => 'system-branding'],
            ],
        ],
        ['id' => 'activity-log', 'label' => 'Activity log', 'icon' => '🕓', 'href' => 'activity-log'],
        [
            'id' => 'security', 'label' => 'Security', 'icon' => '🔒',
            'children' => [
                ['id' => 'security-logins', 'label' => 'Login history', 'href' => 'security-logins'],
                ['id' => 'security-ip', 'label' => 'IP blocking', 'href' => 'security-ip'],
            ],
        ],
    ];
}

/** Permission required to see each nav id — omitted ids are open to any logged-in admin. */
const AB_ADMIN_NAV_PERMISSIONS = [
    'customers' => 'customers.view',
    'hosting' => 'services.view',
    'domains' => 'domains.view',
    'dns' => 'domains.view',
    'email-accounts' => 'services.view',
    'services' => 'services.view',
    'website-php' => 'services.view',
    'website-wordpress' => 'services.view',
    'website-nodejs' => 'services.view',
    'website-python' => 'services.view',
    'website-golang' => 'services.view',
    'orders' => 'orders.view',
    'invoices' => 'invoices.view',
    'refunds' => 'invoices.view',
    'promo-codes' => 'plans.view',
    'plans' => 'plans.view',
    'reports' => 'reports.view',
    'comm-announcements' => 'communication.view',
    'comm-campaigns' => 'communication.view',
    'comm-notifications' => 'communication.view',
    'comm-chat' => 'communication.view',
    'admins' => 'admins.view',
    'roles' => 'admins.view',
    'system-general' => 'system.view',
    'system-company' => 'system.view',
    'system-payment' => 'system.view',
    'system-smtp' => 'system.view',
    'system-branding' => 'system.view',
    'security-logins' => 'security.view',
    'security-ip' => 'security.view',
];

function ab_admin_nav_group_open(string $page, array $item): bool
{
    if (($item['id'] ?? '') === $page) {
        return true;
    }
    foreach ($item['children'] ?? [] as $child) {
        if (($child['id'] ?? '') === $page) {
            return true;
        }
    }
    return false;
}

function ab_admin_nav_active(string $page, string $id): bool
{
    if ($page === $id) {
        return true;
    }
    // plan-edit and admin-edit belong to their list pages
    if ($id === 'plans' && $page === 'plan-edit') {
        return true;
    }
    if ($id === 'admins' && $page === 'admin-edit') {
        return true;
    }
    return false;
}
