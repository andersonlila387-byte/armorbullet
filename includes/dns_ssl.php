<?php
/**
 * DNS readiness check + Let's Encrypt SSL request (T4).
 * Customers point A → server IP; we verify then apply SSL via aaPanel.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/plan_entitlements.php';

/**
 * Normalize customer domain (no scheme, no trailing dot, lowercase, strip leading www for apex ops).
 */
function ab_dns_normalize_domain(string $domain): string
{
    $domain = strtolower(trim($domain));
    $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;
    $domain = preg_replace('#/.*$#', '', $domain) ?? $domain;
    $domain = rtrim($domain, '.');
    $domain = preg_replace('/^www\./', '', $domain) ?? $domain;
    return $domain;
}

/**
 * Resolve A records for a hostname (follows one level of CNAME).
 *
 * @return list<string>
 */
function ab_dns_resolve_a(string $host): array
{
    $host = strtolower(trim($host));
    $host = rtrim($host, '.');
    if ($host === '') {
        return [];
    }

    $ips = [];

    // Prefer dns_get_record when available
    if (function_exists('dns_get_record')) {
        $a = @dns_get_record($host, DNS_A);
        if (is_array($a)) {
            foreach ($a as $row) {
                if (!empty($row['ip']) && filter_var($row['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ips[] = (string) $row['ip'];
                }
            }
        }
        if ($ips === []) {
            $c = @dns_get_record($host, DNS_CNAME);
            if (is_array($c)) {
                foreach ($c as $row) {
                    $target = (string) ($row['target'] ?? '');
                    if ($target === '') {
                        continue;
                    }
                    $target = rtrim($target, '.');
                    $via = @dns_get_record($target, DNS_A);
                    if (is_array($via)) {
                        foreach ($via as $vr) {
                            if (!empty($vr['ip']) && filter_var($vr['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                                $ips[] = (string) $vr['ip'];
                            }
                        }
                    }
                    $gb = @gethostbynamel($target);
                    if (is_array($gb)) {
                        foreach ($gb as $ip) {
                            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                                $ips[] = $ip;
                            }
                        }
                    }
                }
            }
        }
    }

    if ($ips === []) {
        $gb = @gethostbynamel($host);
        if (is_array($gb)) {
            foreach ($gb as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ips[] = $ip;
                }
            }
        }
    }

    return array_values(array_unique($ips));
}

/**
 * Check apex + www A records against our server IP.
 *
 * @return array{
 *   ok:bool,
 *   ready:bool,
 *   domain:string,
 *   expected_ip:string,
 *   root:array{host:string,status:string,ips:list<string>,ok:bool},
 *   www:array{host:string,status:string,ips:list<string>,ok:bool},
 *   checked_at:string,
 *   message:string
 * }
 */
function ab_dns_check(string $domain, ?string $expectedIp = null): array
{
    $domain = ab_dns_normalize_domain($domain);
    $expectedIp = $expectedIp !== null && $expectedIp !== ''
        ? $expectedIp
        : ab_aapanel_server_ip();

    if ($domain === '' || !str_contains($domain, '.')) {
        return [
            'ok' => false,
            'ready' => false,
            'domain' => $domain,
            'expected_ip' => $expectedIp,
            'root' => ['host' => $domain, 'status' => 'missing', 'ips' => [], 'ok' => false],
            'www' => ['host' => 'www.' . $domain, 'status' => 'missing', 'ips' => [], 'ok' => false],
            'checked_at' => date('c'),
            'message' => 'Invalid domain',
        ];
    }

    $rootIps = ab_dns_resolve_a($domain);
    $wwwIps = ab_dns_resolve_a('www.' . $domain);

    $root = ab_dns_host_status($domain, $rootIps, $expectedIp);
    $www = ab_dns_host_status('www.' . $domain, $wwwIps, $expectedIp);

    // Ready for HTTP SSL when apex points here (www is recommended, not always required)
    $ready = $root['ok'];

    $parts = [];
    $parts[] = $root['ok']
        ? 'Apex (@) → ' . $expectedIp
        : ($root['status'] === 'missing'
            ? 'Apex (@) has no A record yet'
            : 'Apex (@) points to ' . implode(', ', $root['ips']) . ' (need ' . $expectedIp . ')');
    $parts[] = $www['ok']
        ? 'www → ' . $expectedIp
        : ($www['status'] === 'missing'
            ? 'www not set (optional but recommended)'
            : 'www points to ' . implode(', ', $www['ips']));

    return [
        'ok' => true,
        'ready' => $ready,
        'domain' => $domain,
        'expected_ip' => $expectedIp,
        'root' => $root,
        'www' => $www,
        'checked_at' => date('c'),
        'message' => implode(' · ', $parts),
    ];
}

/**
 * @param list<string> $ips
 * @return array{host:string,status:string,ips:list<string>,ok:bool}
 */
function ab_dns_host_status(string $host, array $ips, string $expectedIp): array
{
    if ($ips === []) {
        return ['host' => $host, 'status' => 'missing', 'ips' => [], 'ok' => false];
    }
    $ok = in_array($expectedIp, $ips, true);
    return [
        'host' => $host,
        'status' => $ok ? 'ok' : 'wrong',
        'ips' => $ips,
        'ok' => $ok,
    ];
}

/**
 * Badge CSS helper for UI.
 */
function ab_dns_status_badge_class(string $status): string
{
    return match ($status) {
        'ok' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
        'wrong' => 'bg-amber-100 text-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
        'missing' => 'bg-neutral-100 text-neutral-600 dark:bg-dark dark:text-neutral-400',
        default => 'bg-neutral-100 text-neutral-500 dark:bg-dark dark:text-neutral-500',
    };
}

function ab_dns_status_label(string $status): string
{
    return match ($status) {
        'ok' => 'OK',
        'wrong' => 'Wrong IP',
        'missing' => 'Not set',
        default => $status,
    };
}

/**
 * Run DNS check for a customer service and persist result in meta.
 *
 * @return array{ok:bool,error?:string,check?:array,meta?:array}
 */
function ab_hosting_dns_check(int $serviceId, int $customerId): array
{
    ab_services_ensure_tables();
    try {
        $st = ab_db()->prepare(
            "SELECT * FROM customer_services
             WHERE id = ? AND customer_id = ? AND service_type IN ('hosting','vps') LIMIT 1"
        );
        $st->execute([$serviceId, $customerId]);
        $svc = $st->fetch();
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Service lookup failed'];
    }
    if (!$svc) {
        return ['ok' => false, 'error' => 'Service not found'];
    }

    $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
    if (!is_array($meta)) {
        $meta = [];
    }

    $domain = (string) ($svc['domain_name'] ?? $meta['domain'] ?? $meta['custom_domain'] ?? '');
    $domain = ab_dns_normalize_domain($domain);
    if ($domain === '') {
        return ['ok' => false, 'error' => 'Connect a domain first'];
    }

    $check = ab_dns_check($domain);
    $meta['dns_check'] = [
        'ready' => $check['ready'],
        'root' => $check['root'],
        'www' => $check['www'],
        'expected_ip' => $check['expected_ip'],
        'message' => $check['message'],
        'checked_at' => $check['checked_at'],
    ];
    $meta['domain'] = $domain;

    try {
        ab_db()->prepare('UPDATE customer_services SET meta_json = ? WHERE id = ? AND customer_id = ?')
            ->execute([json_encode($meta), $serviceId, $customerId]);
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Could not save DNS check'];
    }

    return ['ok' => true, 'check' => $check, 'meta' => $meta];
}

/**
 * Request free SSL via aaPanel when DNS is ready (or force).
 *
 * @return array{ok:bool,error?:string,ssl?:array,check?:array,meta?:array}
 */
function ab_hosting_ssl_request(int $serviceId, int $customerId, bool $force = false): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel is not configured'];
    }

    ab_services_ensure_tables();
    try {
        $st = ab_db()->prepare(
            "SELECT * FROM customer_services
             WHERE id = ? AND customer_id = ? AND service_type IN ('hosting','vps') LIMIT 1"
        );
        $st->execute([$serviceId, $customerId]);
        $svc = $st->fetch();
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Service lookup failed'];
    }
    if (!$svc) {
        return ['ok' => false, 'error' => 'Service not found'];
    }

    $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
    if (!is_array($meta)) {
        $meta = [];
    }

    $planSlug = (string) ($svc['plan_slug'] ?? $meta['plan_slug'] ?? $meta['slug'] ?? '');
    $ent = ab_plan_entitlements($planSlug, $meta);
    // SSL included on all plans via config auto_ssl; still respect explicit false
    if (empty($ent['auto_ssl']) && !$force) {
        return ['ok' => false, 'error' => 'SSL is not enabled on this plan'];
    }

    $domain = ab_dns_normalize_domain(
        (string) ($svc['domain_name'] ?? $meta['domain'] ?? $meta['custom_domain'] ?? '')
    );
    if ($domain === '') {
        return ['ok' => false, 'error' => 'Connect a domain first'];
    }

    // Live DNS check
    $check = ab_dns_check($domain);
    $meta['dns_check'] = [
        'ready' => $check['ready'],
        'root' => $check['root'],
        'www' => $check['www'],
        'expected_ip' => $check['expected_ip'],
        'message' => $check['message'],
        'checked_at' => $check['checked_at'],
    ];

    if (!$check['ready'] && !$force) {
        try {
            ab_db()->prepare('UPDATE customer_services SET meta_json = ? WHERE id = ? AND customer_id = ?')
                ->execute([json_encode($meta), $serviceId, $customerId]);
        } catch (Throwable $e) {
        }
        return [
            'ok' => false,
            'error' => 'DNS not ready. Point A @ to ' . $check['expected_ip'] . ' first. ' . $check['message'],
            'check' => $check,
            'meta' => $meta,
        ];
    }

    // Site name on panel may still be old path name
    $siteName = (string) ($meta['site_name'] ?? $meta['domain'] ?? $domain);
    if ($siteName === '') {
        $siteName = $domain;
    }

    // Apply for apex; also try www in domains list if www OK
    $domains = [$domain];
    if (!empty($check['www']['ok'])) {
        $domains[] = 'www.' . $domain;
    }

    $ssl = ab_aapanel_apply_ssl_domains($domains, $siteName);
    // Fallback single-name call
    if (empty($ssl['ok'])) {
        $ssl = ab_aapanel_apply_ssl($domain);
    }
    if (empty($ssl['ok']) && $siteName !== $domain) {
        $ssl = ab_aapanel_apply_ssl($siteName);
    }

    $meta['ssl'] = [
        'ok' => !empty($ssl['ok']),
        'detail' => !empty($ssl['ok'])
            ? 'Certificate requested for ' . implode(', ', $domains)
            : ($ssl['error'] ?? 'SSL request failed — ensure DNS points here and HTTP works'),
        'domains' => $domains,
        'attempted_at' => date('c'),
        'force' => $force,
    ];
    $meta['domain'] = $domain;

    try {
        ab_db()->prepare('UPDATE customer_services SET meta_json = ? WHERE id = ? AND customer_id = ?')
            ->execute([json_encode($meta), $serviceId, $customerId]);
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'SSL may have been requested but could not save status'];
    }

    if (empty($ssl['ok'])) {
        return [
            'ok' => false,
            'error' => $meta['ssl']['detail'],
            'ssl' => $meta['ssl'],
            'check' => $check,
            'meta' => $meta,
        ];
    }

    return [
        'ok' => true,
        'ssl' => $meta['ssl'],
        'check' => $check,
        'meta' => $meta,
    ];
}

/**
 * Apply cert for one or more hostnames via aaPanel ACME API.
 * Keeps www. hostnames (unlike ab_dns_normalize_domain).
 *
 * @param list<string> $domains
 */
function ab_aapanel_apply_ssl_domains(array $domains, string $authTo = ''): array
{
    $clean = [];
    foreach ($domains as $d) {
        $d = strtolower(trim((string) $d));
        $d = preg_replace('#^https?://#', '', $d) ?? $d;
        $d = preg_replace('#/.*$#', '', $d) ?? $d;
        $d = rtrim($d, '.');
        if ($d !== '' && str_contains($d, '.')) {
            $clean[] = $d;
        }
    }
    $clean = array_values(array_unique($clean));
    if ($clean === []) {
        return ['ok' => false, 'error' => 'No domains for SSL'];
    }
    if ($authTo === '') {
        $authTo = ab_dns_normalize_domain($clean[0]);
    }

    $res = ab_aapanel_request('/acme?action=apply_cert_api', [
        'domains' => json_encode($clean),
        'auth_type' => 'http',
        'auth_to' => $authTo,
        'auto_wildcard' => 0,
        'id' => 0,
    ], ['timeout' => 120]);

    if (!empty($res['ok'])) {
        return $res;
    }

    // Some panels want siteName + domain list differently
    $res2 = ab_aapanel_request('/site?action=SetSSL', [
        'type' => '1',
        'siteName' => $authTo,
        'domain' => $clean[0],
    ], ['timeout' => 120]);

    if (!empty($res2['ok'])) {
        return $res2;
    }

    return [
        'ok' => false,
        'error' => $res['error'] ?? $res2['error'] ?? 'Could not apply certificate',
        'data' => $res['data'] ?? $res2['data'] ?? null,
    ];
}
