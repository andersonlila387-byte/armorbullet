<?php
/**
 * Hostinger-style subdomains → folder under the main site (T5+).
 *
 * Example: blog.example.com → /www/wwwroot/example.com/blog
 * Customer adds DNS A for the subdomain → server IP.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/plan_entitlements.php';
require_once __DIR__ . '/databases.php'; // ab_hosting_load_service / save_meta
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/dns_ssl.php';

/**
 * Max subdomains for a plan (Hostinger-style: several per site).
 */
function ab_hosting_subdomain_slots(array $meta, array $ent): int
{
    $websites = max(1, (int) ($ent['websites'] ?? ($meta['entitlements']['websites'] ?? 1)));
    // Starter 1 site → still allow several subs; scale with plan
    return max(5, $websites * 5);
}

/**
 * @return list<array{key:string,label:string,host:string,folder:string,path:string,created_at:?string,site_name?:string}>
 */
function ab_hosting_subdomains_from_meta(array $meta): array
{
    $list = [];
    if (empty($meta['subdomains']) || !is_array($meta['subdomains'])) {
        return $list;
    }
    foreach ($meta['subdomains'] as $i => $row) {
        if (!is_array($row) || empty($row['host'])) {
            continue;
        }
        if (!empty($row['deleted'])) {
            continue;
        }
        $list[] = [
            'key' => (string) ($row['key'] ?? ('sub' . $i)),
            'label' => (string) ($row['label'] ?? ''),
            'host' => strtolower((string) $row['host']),
            'folder' => (string) ($row['folder'] ?? ''),
            'path' => (string) ($row['path'] ?? ''),
            'created_at' => isset($row['created_at']) ? (string) $row['created_at'] : null,
            'site_name' => isset($row['site_name']) ? (string) $row['site_name'] : null,
        ];
    }
    return $list;
}

/**
 * Sanitize subdomain label (blog, shop, app1).
 */
function ab_subdomain_sanitize_label(string $label): string
{
    $label = strtolower(trim($label));
    $label = preg_replace('/^https?:\/\//', '', $label) ?? $label;
    // If full host pasted, take left-most label
    if (str_contains($label, '.')) {
        $parts = explode('.', $label);
        $label = $parts[0] ?? '';
    }
    $label = preg_replace('/[^a-z0-9\-]/', '', $label) ?? '';
    $label = trim($label, '-');
    return $label;
}

/**
 * Folder under site root: blog, app/api, staging — no escape.
 */
function ab_subdomain_sanitize_folder(string $folder, string $fallbackLabel): string
{
    $folder = str_replace('\\', '/', trim($folder));
    $folder = trim($folder, '/');
    if ($folder === '') {
        $folder = $fallbackLabel;
    }
    $parts = [];
    foreach (explode('/', $folder) as $seg) {
        $seg = strtolower(trim($seg));
        $seg = preg_replace('/[^a-z0-9_\-]/', '', $seg) ?? '';
        $seg = trim($seg, '-_');
        if ($seg === '' || $seg === '.' || $seg === '..') {
            continue;
        }
        // reserved
        if (in_array($seg, ['wp-admin', 'wp-includes'], true)) {
            continue;
        }
        $parts[] = $seg;
    }
    if ($parts === []) {
        $parts[] = $fallbackLabel !== '' ? $fallbackLabel : 'sub';
    }
    return implode('/', $parts);
}

/**
 * @return array{ok:bool,error?:string,subdomains?:list,slots?:int,used?:int,remaining?:int,apex?:string,root?:string,server_ip?:string}
 */
function ab_hosting_subdomains_info(int $serviceId, int $customerId): array
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return $loaded;
    }
    $svc = $loaded['svc'];
    $meta = $loaded['meta'];
    $planSlug = (string) ($svc['plan_slug'] ?? $meta['plan_slug'] ?? '');
    $ent = ab_plan_entitlements($planSlug, $meta);
    $slots = ab_hosting_subdomain_slots($meta, $ent);
    $subs = ab_hosting_subdomains_from_meta($meta);
    $apex = ab_dns_normalize_domain((string) ($svc['domain_name'] ?? $meta['domain'] ?? $meta['custom_domain'] ?? ''));

    $rootInfo = ab_files_service_root($serviceId, $customerId);
    $root = !empty($rootInfo['ok']) ? (string) $rootInfo['root'] : (string) ($meta['path'] ?? '');

    return [
        'ok' => true,
        'service_id' => $serviceId,
        'label' => (string) ($svc['label'] ?? 'Hosting'),
        'apex' => $apex,
        'root' => $root,
        'server_ip' => ab_aapanel_server_ip(),
        'subdomains' => $subs,
        'slots' => $slots,
        'used' => count($subs),
        'remaining' => max(0, $slots - count($subs)),
    ];
}

/**
 * Create subdomain like Hostinger: host → folder under main site.
 *
 * @param array{label?:string,folder?:string} $opts
 * @return array{ok:bool,error?:string,subdomain?:array,dns?:list}
 */
function ab_hosting_subdomain_create(int $serviceId, int $customerId, array $opts = []): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel is not configured'];
    }

    $info = ab_hosting_subdomains_info($serviceId, $customerId);
    if (empty($info['ok'])) {
        return $info;
    }
    if ((int) $info['remaining'] < 1) {
        return ['ok' => false, 'error' => 'Subdomain limit reached (' . (int) $info['used'] . '/' . (int) $info['slots'] . ')'];
    }

    $apex = (string) $info['apex'];
    if ($apex === '' || !str_contains($apex, '.')) {
        return ['ok' => false, 'error' => 'Connect a primary domain on Hosting first'];
    }

    $label = ab_subdomain_sanitize_label((string) ($opts['label'] ?? ''));
    if ($label === '' || strlen($label) < 1) {
        return ['ok' => false, 'error' => 'Enter a subdomain name (e.g. blog or shop)'];
    }
    if (in_array($label, ['www', 'mail', 'ftp', 'cpanel', 'webmail', 'localhost'], true)) {
        return ['ok' => false, 'error' => 'That subdomain name is reserved'];
    }

    $host = $label . '.' . $apex;
    $folder = ab_subdomain_sanitize_folder((string) ($opts['folder'] ?? $label), $label);

    // Duplicate check
    foreach ($info['subdomains'] as $existing) {
        if (($existing['host'] ?? '') === $host) {
            return ['ok' => false, 'error' => 'Subdomain already exists: ' . $host];
        }
        if (($existing['folder'] ?? '') === $folder) {
            return ['ok' => false, 'error' => 'That folder is already used by ' . ($existing['host'] ?? 'another subdomain')];
        }
    }

    $root = (string) $info['root'];
    if ($root === '') {
        return ['ok' => false, 'error' => 'Site path missing — provision hosting first'];
    }

    $fullPath = rtrim($root, '/') . '/' . $folder;
    // Jail: must stay under root
    $normRoot = ab_files_normalize_path($root);
    $normPath = ab_files_normalize_path($fullPath);
    if ($normPath !== $normRoot && !str_starts_with($normPath . '/', $normRoot . '/')) {
        return ['ok' => false, 'error' => 'Invalid folder path'];
    }

    // Create folder(s)
    $mkdir = ab_aapanel_request('/files?action=CreateDir', ['path' => $normPath]);
    if (empty($mkdir['ok'])) {
        // Parent chain: create nested
        $acc = $normRoot;
        foreach (explode('/', $folder) as $seg) {
            $acc .= '/' . $seg;
            ab_aapanel_request('/files?action=CreateDir', ['path' => $acc]);
        }
    }

    // Placeholder index so empty folder isn't 403 forever
    $indexPath = $normPath . '/index.html';
    ab_aapanel_request('/files?action=CreateFile', ['path' => $indexPath]);
    ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $indexPath,
        'data' => "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><title>" . htmlspecialchars($host, ENT_QUOTES, 'UTF-8') . "</title></head>"
            . "<body style=\"font-family:system-ui;padding:2rem\"><h1>" . htmlspecialchars($host, ENT_QUOTES, 'UTF-8') . "</h1>"
            . "<p>Subdomain document root: <code>" . htmlspecialchars($folder, ENT_QUOTES, 'UTF-8') . "</code></p>"
            . "<p>Upload files via File Manager into this folder.</p></body></html>",
        'encoding' => 'utf-8',
    ], ['timeout' => 30]);

    $loaded = ab_hosting_load_service($serviceId, $customerId);
    $meta = $loaded['meta'];
    $php = (string) ($meta['php_version'] ?? $meta['entitlements']['php_version'] ?? '82');
    $php = preg_replace('/[^0-9]/', '', $php) ?: '82';

    // Separate aaPanel site with document root = folder (Hostinger-style)
    $site = ab_aapanel_add_site([
        'domain' => $host,
        'path' => $normPath,
        'php' => $php,
        'ps' => 'AB sub ' . $host . ' → ' . $folder,
        'ftp' => false,
        'sql' => false,
    ]);

    if (empty($site['ok'])) {
        // Fallback: bind as alias domain on main site (same root — less ideal)
        // Still better than total failure if path-site already exists
        $err = (string) ($site['error'] ?? 'AddSite failed');
        if (stripos($err, 'exist') !== false || stripos($err, 'already') !== false) {
            // Site name taken — try find and continue storing
        } else {
            return [
                'ok' => false,
                'error' => 'Could not create subdomain site: ' . $err,
                'data' => $site['data'] ?? null,
            ];
        }
    }

    $row = [
        'key' => 'sub_' . $label . '_' . substr(bin2hex(random_bytes(3)), 0, 6),
        'label' => $label,
        'host' => $host,
        'folder' => $folder,
        'path' => $normPath,
        'site_name' => $host,
        'created_at' => date('c'),
        'panel_ok' => !empty($site['ok']),
    ];

    $subs = is_array($meta['subdomains'] ?? null) ? $meta['subdomains'] : [];
    $subs[] = $row;
    $meta['subdomains'] = $subs;

    if (!ab_hosting_save_meta($serviceId, $customerId, $meta)) {
        return ['ok' => false, 'error' => 'Subdomain may exist on server but could not save meta'];
    }

    $serverIp = ab_aapanel_server_ip();
    $dns = [
        [
            'type' => 'A',
            'host' => $label,
            'value' => $serverIp,
            'ttl' => '300',
            'note' => $host . ' → our server',
        ],
    ];

    // Optional SSL if DNS already points (often not yet)
    if (!empty($meta['entitlements']['auto_ssl']) || true) {
        // Don't block create; SSL can be requested later when DNS ready
    }

    return [
        'ok' => true,
        'subdomain' => $row,
        'dns' => $dns,
        'message' => 'Created ' . $host . ' → folder /' . $folder . '. Point DNS A ' . $label . ' to ' . $serverIp,
    ];
}

/**
 * Soft-delete subdomain record (files kept; optional panel delete later).
 *
 * @return array{ok:bool,error?:string}
 */
function ab_hosting_subdomain_delete(int $serviceId, int $customerId, string $keyOrHost): array
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return $loaded;
    }
    $meta = $loaded['meta'];
    $subs = is_array($meta['subdomains'] ?? null) ? $meta['subdomains'] : [];
    $found = false;
    $keyOrHost = strtolower(trim($keyOrHost));
    foreach ($subs as $i => $row) {
        if (!is_array($row)) {
            continue;
        }
        $key = strtolower((string) ($row['key'] ?? ''));
        $host = strtolower((string) ($row['host'] ?? ''));
        if ($key === $keyOrHost || $host === $keyOrHost) {
            $subs[$i]['deleted'] = true;
            $subs[$i]['deleted_at'] = date('c');
            $found = true;
            // Best-effort remove site from panel (files stay under main root)
            $siteName = (string) ($row['site_name'] ?? $row['host'] ?? '');
            if ($siteName !== '' && ab_aapanel_configured()) {
                ab_aapanel_delete_site_by_name($siteName);
            }
            break;
        }
    }
    if (!$found) {
        return ['ok' => false, 'error' => 'Subdomain not found'];
    }
    $meta['subdomains'] = $subs;
    ab_hosting_save_meta($serviceId, $customerId, $meta);
    return ['ok' => true];
}

/**
 * Delete website from aaPanel by name (best-effort).
 */
function ab_aapanel_delete_site_by_name(string $siteName): array
{
    $found = ab_aapanel_find_site($siteName);
    if (empty($found['ok']) || empty($found['id'])) {
        return ['ok' => false, 'error' => $found['error'] ?? 'Site not found'];
    }
    // BT: DeleteSite id, webname, ftp=0, database=0, path=0 (keep files)
    $res = ab_aapanel_request('/site?action=DeleteSite', [
        'id' => (int) $found['id'],
        'webname' => (string) $found['name'],
        'ftp' => 0,
        'database' => 0,
        'path' => 0,
    ]);
    return $res;
}
