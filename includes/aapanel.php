<?php
/**
 * aaPanel API client (BT Panel compatible).
 *
 * Auth (official style):
 *   request_time = unix timestamp
 *   request_token = md5( request_time + md5(api_key) )
 *
 * Enable API in aaPanel: Panel settings → API → bind IP (your app server IP).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * @return array{
 *   url:string,api_key:string,verify_ssl:bool,timeout:int,note:string,
 *   sites_root:string,php_version:string,default_domain_suffix:string,
 *   create_ftp:bool,create_db:bool,auto_ssl:bool,server_ip:string
 * }
 */
function ab_aapanel_config(): array
{
    $c = ab_config()['aapanel'] ?? [];
    return [
        'url' => rtrim((string) ($c['url'] ?? ''), '/'),
        'api_key' => (string) ($c['api_key'] ?? $c['key'] ?? ''),
        'verify_ssl' => array_key_exists('verify_ssl', $c) ? (bool) $c['verify_ssl'] : false,
        'timeout' => (int) ($c['timeout'] ?? 20),
        'note' => (string) ($c['note'] ?? ''),
        'sites_root' => rtrim((string) ($c['sites_root'] ?? '/www/wwwroot'), '/'),
        'php_version' => (string) ($c['php_version'] ?? '74'),
        'default_domain_suffix' => ltrim((string) ($c['default_domain_suffix'] ?? 'armorbullet.host'), '.'),
        'create_ftp' => array_key_exists('create_ftp', $c) ? (bool) $c['create_ftp'] : false,
        'create_db' => array_key_exists('create_db', $c) ? (bool) $c['create_db'] : true,
        'auto_ssl' => array_key_exists('auto_ssl', $c) ? (bool) $c['auto_ssl'] : false,
        // Public IPv4 customers should point A records to (falls back to panel host IP)
        'server_ip' => (string) ($c['server_ip'] ?? ''),
    ];
}

/**
 * Server IP for DNS A records (config → panel host resolve → last known).
 */
function ab_aapanel_server_ip(): string
{
    $cfg = ab_aapanel_config();
    if ($cfg['server_ip'] !== '' && filter_var($cfg['server_ip'], FILTER_VALIDATE_IP)) {
        return $cfg['server_ip'];
    }
    // Resolve panel hostname
    $host = (string) (parse_url($cfg['url'], PHP_URL_HOST) ?? '');
    if ($host !== '') {
        $ips = @gethostbynamel($host);
        if (is_array($ips) && $ips !== []) {
            return $ips[0];
        }
    }
    return '198.23.221.49'; // known armorbullet server fallback
}

/**
 * DNS rows to show customers connecting an external domain.
 *
 * @return list<array{type:string,host:string,value:string,ttl:string,note:string}>
 */
function ab_aapanel_dns_records_for_domain(string $domain): array
{
    $domain = strtolower(trim($domain));
    $domain = preg_replace('/^www\./', '', $domain) ?? $domain;
    $ip = ab_aapanel_server_ip();
    return [
        [
            'type' => 'A',
            'host' => '@',
            'value' => $ip,
            'ttl' => '300',
            'note' => 'Root domain → our server',
        ],
        [
            'type' => 'A',
            'host' => 'www',
            'value' => $ip,
            'ttl' => '300',
            'note' => 'www subdomain → our server',
        ],
        [
            'type' => 'CNAME',
            'host' => 'www',
            'value' => $domain . '.',
            'ttl' => '300',
            'note' => 'Optional instead of www A record (use A OR CNAME, not both)',
        ],
    ];
}

function ab_aapanel_configured(): bool
{
    $c = ab_aapanel_config();
    return $c['url'] !== '' && $c['api_key'] !== '';
}

/**
 * Low-level POST to aaPanel.
 *
 * @param array<string,scalar|null> $params extra form fields
 * @return array{ok:bool,http:int,error?:string,data?:mixed,raw?:string,latency_ms?:int}
 */
/**
 * @param array<string,scalar|null> $params
 * @param array{timeout?:int} $opts
 */
function ab_aapanel_request(string $path, array $params = [], array $opts = []): array
{
    $cfg = ab_aapanel_config();
    if ($cfg['url'] === '') {
        return ['ok' => false, 'http' => 0, 'error' => 'aapanel.url is empty in config'];
    }
    if ($cfg['api_key'] === '') {
        return ['ok' => false, 'http' => 0, 'error' => 'aapanel.api_key is empty — enable API in aaPanel and paste the key'];
    }

    $path = '/' . ltrim($path, '/');
    $url = $cfg['url'] . $path;

    $requestTime = (string) time();
    $requestToken = md5($requestTime . '' . md5($cfg['api_key']));

    $body = array_merge([
        'request_time' => $requestTime,
        'request_token' => $requestToken,
    ], $params);

    $timeout = (int) ($opts['timeout'] ?? $cfg['timeout']);
    if ($timeout < 10) {
        $timeout = 10;
    }

    $t0 = microtime(true);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($body),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => min(15, $timeout),
        CURLOPT_SSL_VERIFYPEER => $cfg['verify_ssl'],
        CURLOPT_SSL_VERIFYHOST => $cfg['verify_ssl'] ? 2 : 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'User-Agent: ArmorbulletHost-aaPanel/1.0',
        ],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $ms = (int) round((microtime(true) - $t0) * 1000);

    if ($raw === false) {
        return ['ok' => false, 'http' => $http, 'error' => $err ?: 'cURL failed', 'latency_ms' => $ms];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        // Sometimes HTML login page if wrong port / API not enabled
        $snippet = mb_substr(trim(strip_tags($raw)), 0, 180);
        return [
            'ok' => false,
            'http' => $http,
            'error' => 'Non-JSON response (API disabled, wrong URL, or IP not whitelisted?). ' . $snippet,
            'raw' => $raw,
            'latency_ms' => $ms,
        ];
    }

    // aaPanel success shapes vary: status true/1, or siteStatus, or bare payload
    $status = $data['status'] ?? null;
    if ($status === false || $status === 0 || $status === 'false') {
        $msg = (string) ($data['msg'] ?? $data['error_msg'] ?? 'aaPanel returned error');
        return ['ok' => false, 'http' => $http, 'error' => $msg, 'data' => $data, 'latency_ms' => $ms];
    }
    if (array_key_exists('siteStatus', $data) && $data['siteStatus'] === false) {
        $msg = (string) ($data['msg'] ?? 'AddSite failed');
        return ['ok' => false, 'http' => $http, 'error' => $msg, 'data' => $data, 'latency_ms' => $ms];
    }

    return ['ok' => true, 'http' => $http, 'data' => $data, 'latency_ms' => $ms];
}

/**
 * Pick a PHP version that exists on the panel (fallback to first non-static).
 */
function ab_aapanel_resolve_php_version(string $preferred): string
{
    $preferred = preg_replace('/[^0-9]/', '', $preferred) ?: '82';
    $list = ab_aapanel_request('/site?action=GetPHPVersion', []);
    $versions = [];
    if (!empty($list['ok']) && is_array($list['data'] ?? null)) {
        foreach ($list['data'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $v = preg_replace('/[^0-9]/', '', (string) ($row['version'] ?? ''));
            if ($v !== '' && $v !== '00') {
                $versions[] = $v;
            }
        }
    }
    if ($versions === []) {
        return $preferred;
    }
    if (in_array($preferred, $versions, true)) {
        return $preferred;
    }
    // Prefer newest installed
    rsort($versions, SORT_STRING);
    return $versions[0];
}

/** Random password safe for panel DB/FTP (no ambiguous chars). */
function ab_aapanel_random_password(int $len = 14): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $out = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

/** Sanitize subdomain / db username pieces. */
function ab_aapanel_slug(string $s, int $max = 16): string
{
    $s = strtolower(preg_replace('/[^a-z0-9]+/i', '', $s) ?? '');
    if ($s === '') {
        $s = 'site';
    }
    return substr($s, 0, $max);
}

/**
 * Create a PHP website in aaPanel.
 *
 * @param array{domain:string,path?:string,php?:string,ps?:string,ftp?:bool,ftp_user?:string,ftp_pass?:string,sql?:bool,db_user?:string,db_pass?:string,db_name?:string} $opts
 * @return array{ok:bool,error?:string,data?:mixed,domain?:string,path?:string,ftp?:array,database?:array}
 */
function ab_aapanel_add_site(array $opts): array
{
    $cfg = ab_aapanel_config();
    $domain = strtolower(trim((string) ($opts['domain'] ?? '')));
    if ($domain === '' || !preg_match('/^[a-z0-9]([a-z0-9\-\.]*[a-z0-9])?$/i', $domain)) {
        return ['ok' => false, 'error' => 'Invalid domain for AddSite'];
    }

    $path = (string) ($opts['path'] ?? ($cfg['sites_root'] . '/' . $domain));
    $php = (string) ($opts['php'] ?? $cfg['php_version']);
    // version like 74, 80, 81 (no dots)
    $php = preg_replace('/[^0-9]/', '', $php) ?: '82';
    $php = ab_aapanel_resolve_php_version($php);
    $ps = (string) ($opts['ps'] ?? ('Armorbullet ' . $domain));

    $webname = json_encode([
        'domain' => $domain,
        'domainlist' => [],
        'count' => 0,
    ], JSON_UNESCAPED_SLASHES);

    $params = [
        'webname' => $webname,
        'path' => $path,
        'type_id' => 0,
        'type' => 'PHP',
        'version' => $php,
        'port' => '80',
        'ps' => $ps,
        'ftp' => !empty($opts['ftp']) ? 'true' : 'false',
        'sql' => !empty($opts['sql']) ? 'MySQL' : 'false',
        'codeing' => 'utf8mb4',
    ];

    if (!empty($opts['ftp'])) {
        $params['ftp_username'] = (string) ($opts['ftp_user'] ?? ab_aapanel_slug(str_replace('.', '', $domain), 12));
        $params['ftp_password'] = (string) ($opts['ftp_pass'] ?? ab_aapanel_random_password(12));
    } else {
        $params['ftp_username'] = '';
        $params['ftp_password'] = '';
    }

    if (!empty($opts['sql'])) {
        $params['datauser'] = (string) ($opts['db_user'] ?? ab_aapanel_slug(str_replace('.', '_', $domain), 12));
        $params['datapassword'] = (string) ($opts['db_pass'] ?? ab_aapanel_random_password(14));
        // Some panels also want "name" for DB
        $params['data_name'] = (string) ($opts['db_name'] ?? $params['datauser']);
    } else {
        $params['datauser'] = '';
        $params['datapassword'] = '';
    }

    $res = ab_aapanel_request('/site?action=AddSite', $params);
    if (empty($res['ok'])) {
        return [
            'ok' => false,
            'error' => $res['error'] ?? 'AddSite failed',
            'data' => $res['data'] ?? null,
            'domain' => $domain,
            'path' => $path,
        ];
    }

    $out = [
        'ok' => true,
        'data' => $res['data'] ?? null,
        'domain' => $domain,
        'path' => $path,
        'php_version' => $php,
    ];
    if (!empty($opts['ftp'])) {
        $out['ftp'] = [
            'user' => $params['ftp_username'],
            'password' => $params['ftp_password'],
        ];
    }
    if (!empty($opts['sql'])) {
        $out['database'] = [
            'name' => $params['data_name'] ?? $params['datauser'],
            'user' => $params['datauser'],
            'password' => $params['datapassword'],
        ];
    }
    return $out;
}

/**
 * Create MySQL database only (if not created with site).
 *
 * @return array{ok:bool,error?:string,database?:array{name:string,user:string,password:string},data?:mixed}
 */
function ab_aapanel_add_database(string $name, string $user, string $password, string $ps = ''): array
{
    $name = ab_aapanel_slug($name, 16);
    $user = ab_aapanel_slug($user, 16);
    if ($name === '' || $user === '') {
        return ['ok' => false, 'error' => 'Invalid database name/user'];
    }
    $res = ab_aapanel_request('/database?action=AddDatabase', [
        'name' => $name,
        'codeing' => 'utf8mb4',
        'db_user' => $user,
        'password' => $password,
        'dataAccess' => '127.0.0.1',
        'address' => '127.0.0.1',
        'ps' => $ps !== '' ? $ps : $name,
        'dtype' => 'MySQL',
    ]);
    if (empty($res['ok'])) {
        return ['ok' => false, 'error' => $res['error'] ?? 'AddDatabase failed', 'data' => $res['data'] ?? null];
    }
    return [
        'ok' => true,
        'database' => ['name' => $name, 'user' => $user, 'password' => $password],
        'data' => $res['data'] ?? null,
    ];
}

/**
 * Best-effort Let's Encrypt via panel (may fail if DNS not pointed yet).
 */
function ab_aapanel_apply_ssl(string $siteName): array
{
    // Common BT endpoint for applying free cert
    $res = ab_aapanel_request('/acme?action=apply_cert_api', [
        'domains' => json_encode([$siteName]),
        'auth_type' => 'http',
        'auth_to' => $siteName,
        'auto_wildcard' => 0,
        'id' => 0,
    ]);
    if (!empty($res['ok'])) {
        return $res;
    }
    // Fallback older path
    return ab_aapanel_request('/site?action=SetSSL', [
        'type' => '1',
        'siteName' => $siteName,
    ]);
}

/**
 * Full hosting package on aaPanel for one customer service.
 * Uses plan entitlements (FTP/DB/SSL/PHP/disk) based on plan_slug paid for.
 *
 * @param array{customer_id:int,service_id:int,domain?:string,label?:string,plan_slug?:string} $ctx
 * @return array{ok:bool,error?:string,meta:array<string,mixed>}
 */
function ab_aapanel_provision_hosting(array $ctx): array
{
    if (!ab_aapanel_configured()) {
        return [
            'ok' => false,
            'error' => 'aaPanel not configured',
            'meta' => ['aapanel' => 'skipped', 'reason' => 'no_api_key_or_url'],
        ];
    }

    require_once __DIR__ . '/plan_entitlements.php';

    $cfg = ab_aapanel_config();
    $customerId = (int) ($ctx['customer_id'] ?? 0);
    $serviceId = (int) ($ctx['service_id'] ?? 0);
    $planSlug = (string) ($ctx['plan_slug'] ?? $ctx['slug'] ?? '');
    $ent = ab_plan_entitlements($planSlug, $ctx);

    $domain = strtolower(trim((string) ($ctx['domain'] ?? '')));

    if ($domain === '' || !str_contains($domain, '.')) {
        // Temporary hostname until customer attaches a domain
        $suffix = $cfg['default_domain_suffix'] ?: 'armorbullet.host';
        $domain = 'c' . $customerId . '-s' . $serviceId . '.' . $suffix;
    }

    $ftpUser = 'f' . ab_aapanel_slug((string) $customerId . $serviceId, 10);
    $ftpPass = ab_aapanel_random_password(12);
    $dbUser = 'd' . ab_aapanel_slug((string) $customerId . $serviceId, 10);
    $dbPass = ab_aapanel_random_password(14);
    $dbName = $dbUser;

    $createFtp = !empty($ent['create_ftp']);
    $createDb = !empty($ent['create_db']);
    $autoSsl = !empty($ent['auto_ssl']);
    $phpVer = (string) ($ent['php_version'] ?? $cfg['php_version']);

    // Don't attempt LE SSL on temp subdomains of our suffix unless real custom domain
    $isTempHost = str_ends_with($domain, '.' . $cfg['default_domain_suffix'])
        && str_starts_with($domain, 'c' . $customerId . '-s');
    if ($isTempHost) {
        $autoSsl = false; // wait until customer connects real domain
    }

    $site = ab_aapanel_add_site([
        'domain' => $domain,
        'php' => $phpVer,
        'ps' => 'AB ' . $ent['plan_name'] . ' cust#' . $customerId . ' svc#' . $serviceId,
        'ftp' => $createFtp,
        'ftp_user' => $ftpUser,
        'ftp_pass' => $ftpPass,
        'sql' => $createDb,
        'db_user' => $dbUser,
        'db_pass' => $dbPass,
        'db_name' => $dbName,
    ]);

    $meta = [
        'aapanel' => true,
        'domain' => $domain,
        'path' => $site['path'] ?? ($cfg['sites_root'] . '/' . $domain),
        'php_version' => $site['php_version'] ?? $phpVer,
        'provisioned_at' => date('c'),
        'plan_slug' => $ent['plan_slug'],
        'plan_name' => $ent['plan_name'],
        'label' => $ctx['label'] ?? null,
        'entitlements' => [
            'disk_gb' => $ent['disk_gb'],
            'bandwidth_tb' => $ent['bandwidth_tb'],
            'websites' => $ent['websites'],
            'email_accounts' => $ent['email_accounts'],
            'db_slots' => $ent['db_slots'],
            'create_ftp' => $createFtp,
            'create_db' => $createDb,
            'auto_ssl' => $autoSsl,
            'ssh' => $ent['ssh'],
            'staging' => $ent['staging'],
            'priority_support' => $ent['priority_support'],
            'features' => $ent['features'],
        ],
    ];

    if (empty($site['ok'])) {
        $meta['error'] = $site['error'] ?? 'AddSite failed';
        $meta['raw'] = $site['data'] ?? null;
        error_log('ab_aapanel_provision_hosting site: ' . ($meta['error'] ?? ''));
        return ['ok' => false, 'error' => $meta['error'], 'meta' => $meta];
    }

    if (!empty($site['ftp'])) {
        $meta['ftp'] = $site['ftp'];
    }
    if (!empty($site['database'])) {
        $meta['database'] = $site['database'];
    } elseif ($createDb && empty($site['database'])) {
        $db = ab_aapanel_add_database($dbName, $dbUser, $dbPass, 'AB ' . $ent['plan_slug'] . ' svc ' . $serviceId);
        if (!empty($db['ok'])) {
            $meta['database'] = $db['database'];
        } else {
            $meta['database_error'] = $db['error'] ?? 'DB create failed';
        }
    }

    // Extra DBs for plans with db_slots > 1 (first already created)
    if ($createDb && $ent['db_slots'] > 1) {
        $extra = [];
        for ($i = 2; $i <= min(5, (int) $ent['db_slots']); $i++) {
            $eu = $dbUser . $i;
            $en = $dbName . $i;
            $ep = ab_aapanel_random_password(14);
            $xr = ab_aapanel_add_database($en, $eu, $ep, 'AB extra ' . $i);
            if (!empty($xr['ok'])) {
                $extra[] = $xr['database'];
            }
        }
        if ($extra !== []) {
            $meta['databases_extra'] = $extra;
        }
    }

    if ($autoSsl && str_contains($domain, '.')) {
        $ssl = ab_aapanel_apply_ssl($domain);
        $meta['ssl'] = [
            'ok' => !empty($ssl['ok']),
            'detail' => $ssl['error'] ?? 'requested',
            'attempted_at' => date('c'),
        ];
    } else {
        $meta['ssl'] = [
            'ok' => false,
            'detail' => $isTempHost
                ? 'SSL deferred until a real domain is connected and DNS points to the server'
                : 'SSL not included for this plan',
            'skipped' => true,
        ];
    }

    $meta['site_response'] = $site['data'] ?? null;
    $meta['site_name'] = $domain;
    return ['ok' => true, 'meta' => $meta, 'domain' => $domain];
}

/**
 * Find site on panel by name (primary domain / folder name).
 * @return array{ok:bool,id?:int,name?:string,error?:string,row?:array}
 */
function ab_aapanel_find_site(string $siteName): array
{
    $siteName = strtolower(trim($siteName));
    $res = ab_aapanel_request('/data?action=getData', [
        'table' => 'sites',
        'limit' => 200,
        'p' => 1,
        'search' => $siteName,
        'type' => '-1',
    ]);
    if (empty($res['ok'])) {
        return ['ok' => false, 'error' => $res['error'] ?? 'Could not list sites'];
    }
    $data = $res['data'] ?? [];
    $rows = [];
    if (isset($data['data']) && is_array($data['data'])) {
        $rows = $data['data'];
    } elseif (is_array($data) && isset($data[0])) {
        $rows = $data;
    }
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = strtolower((string) ($row['name'] ?? ''));
        if ($name === $siteName || $name === str_replace('www.', '', $siteName)) {
            return [
                'ok' => true,
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? $siteName),
                'row' => $row,
            ];
        }
    }
    // partial match
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = strtolower((string) ($row['name'] ?? ''));
        if ($name !== '' && (str_contains($name, $siteName) || str_contains($siteName, $name))) {
            return [
                'ok' => true,
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? $siteName),
                'row' => $row,
            ];
        }
    }
    return ['ok' => false, 'error' => 'Site not found on panel for: ' . $siteName];
}

/**
 * Bind an extra domain (or change primary binding) onto an existing site.
 * Uses aaPanel AddDomain — site folder/data stays the same.
 *
 * @return array{ok:bool,error?:string,data?:mixed}
 */
function ab_aapanel_add_domain_to_site(string $siteName, string $newDomain, int $port = 80): array
{
    $siteName = strtolower(trim($siteName));
    $newDomain = strtolower(trim($newDomain));
    $newDomain = preg_replace('/^https?:\/\//', '', $newDomain) ?? $newDomain;
    $newDomain = rtrim($newDomain, '/');
    $newDomain = preg_replace('/^www\./', '', $newDomain) ?? $newDomain;

    if ($newDomain === '' || !preg_match('/^[a-z0-9]([a-z0-9\-\.]*[a-z0-9])?\.[a-z]{2,}$/i', $newDomain)) {
        return ['ok' => false, 'error' => 'Enter a valid domain (e.g. example.com)'];
    }

    $found = ab_aapanel_find_site($siteName);
    if (empty($found['ok']) || empty($found['id'])) {
        return ['ok' => false, 'error' => $found['error'] ?? 'Site not found on server'];
    }

    $domainParam = $newDomain . ':' . $port;
    // Also add www
    $domainParamWww = 'www.' . $newDomain . ':' . $port;

    $res = ab_aapanel_request('/site?action=AddDomain', [
        'id' => (int) $found['id'],
        'webname' => (string) $found['name'],
        'domain' => $domainParam . "\n" . $domainParamWww,
    ]);

    if (empty($res['ok'])) {
        // Try single domain without www
        $res2 = ab_aapanel_request('/site?action=AddDomain', [
            'id' => (int) $found['id'],
            'webname' => (string) $found['name'],
            'domain' => $domainParam,
        ]);
        if (empty($res2['ok'])) {
            return [
                'ok' => false,
                'error' => $res2['error'] ?? $res['error'] ?? 'AddDomain failed',
                'data' => $res2['data'] ?? $res['data'] ?? null,
            ];
        }
        return ['ok' => true, 'data' => $res2['data'] ?? null, 'domain' => $newDomain, 'site_id' => $found['id']];
    }

    return ['ok' => true, 'data' => $res['data'] ?? null, 'domain' => $newDomain, 'site_id' => $found['id']];
}

/**
 * Change hosting service domain: bind on aaPanel + update local record.
 *
 * @return array{ok:bool,error?:string,domain?:string,dns?:list}
 */
function ab_hosting_change_domain(int $serviceId, int $customerId, string $newDomain): array
{
    require_once __DIR__ . '/services.php';

    $newDomain = strtolower(trim($newDomain));
    $newDomain = preg_replace('/^https?:\/\//', '', $newDomain) ?? $newDomain;
    $newDomain = rtrim(preg_replace('/^www\./', '', $newDomain) ?? $newDomain, '/');

    if ($newDomain === '' || !preg_match('/^[a-z0-9]([a-z0-9\-\.]*[a-z0-9])?\.[a-z]{2,}$/i', $newDomain)) {
        return ['ok' => false, 'error' => 'Enter a valid domain like example.com'];
    }

    try {
        $st = ab_db()->prepare(
            "SELECT * FROM customer_services WHERE id = ? AND customer_id = ? AND service_type IN ('hosting','vps') LIMIT 1"
        );
        $st->execute([$serviceId, $customerId]);
        $svc = $st->fetch();
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Service lookup failed'];
    }
    if (!$svc) {
        return ['ok' => false, 'error' => 'Hosting service not found'];
    }

    $meta = json_decode((string) ($svc['meta_json'] ?? '{}'), true);
    if (!is_array($meta)) {
        $meta = [];
    }

    $siteName = (string) ($meta['site_name'] ?? $meta['domain'] ?? $svc['domain_name'] ?? '');
    $panelOk = false;
    $panelError = null;

    if (ab_aapanel_configured() && $siteName !== '') {
        $add = ab_aapanel_add_domain_to_site($siteName, $newDomain);
        $panelOk = !empty($add['ok']);
        if (!$panelOk) {
            $panelError = $add['error'] ?? 'Could not bind domain on server';
            // If site was never created under temp name, try full provision with new domain
            if (empty($meta['aapanel']) || !empty($meta['error'])) {
                $meta['domain'] = $newDomain;
                $prov = ab_aapanel_provision_hosting([
                    'customer_id' => $customerId,
                    'service_id' => $serviceId,
                    'domain' => $newDomain,
                    'label' => (string) $svc['label'],
                    'plan_slug' => (string) ($svc['plan_slug'] ?? ''),
                ]);
                if (!empty($prov['ok'])) {
                    $panelOk = true;
                    $panelError = null;
                    $meta = array_merge($meta, $prov['meta'] ?? []);
                    $siteName = $newDomain;
                } else {
                    $panelError = $prov['error'] ?? $panelError;
                }
            }
        } else {
            $aliases = $meta['domain_aliases'] ?? [];
            if (!is_array($aliases)) {
                $aliases = [];
            }
            if ($siteName !== '' && $siteName !== $newDomain && !in_array($siteName, $aliases, true)) {
                $aliases[] = $siteName;
            }
            $meta['domain_aliases'] = array_values(array_unique($aliases));
            $meta['domain'] = $newDomain;
            $meta['site_name'] = $siteName; // keep original site folder name for API
            $meta['custom_domain'] = $newDomain;
            $meta['domain_changed_at'] = date('c');

            // Plan may include free SSL — try after domain bind (needs DNS)
            require_once __DIR__ . '/plan_entitlements.php';
            $ent = ab_plan_entitlements((string) ($svc['plan_slug'] ?? $meta['plan_slug'] ?? ''), $meta);
            if (!empty($ent['auto_ssl'])) {
                $ssl = ab_aapanel_apply_ssl($newDomain);
                $meta['ssl'] = [
                    'ok' => !empty($ssl['ok']),
                    'detail' => $ssl['error'] ?? 'requested after domain change',
                    'attempted_at' => date('c'),
                ];
            }
        }
    } elseif (ab_aapanel_configured() && $siteName === '') {
        // No site yet — create with this domain
        $meta['domain'] = $newDomain;
        $prov = ab_aapanel_provision_hosting([
            'customer_id' => $customerId,
            'service_id' => $serviceId,
            'domain' => $newDomain,
            'label' => (string) $svc['label'],
            'plan_slug' => (string) ($svc['plan_slug'] ?? ''),
        ]);
        $panelOk = !empty($prov['ok']);
        $panelError = $prov['error'] ?? null;
        if ($panelOk) {
            $meta = array_merge($meta, $prov['meta'] ?? []);
        }
    } else {
        // No API — still save domain locally + DNS instructions
        $meta['domain'] = $newDomain;
        $meta['custom_domain'] = $newDomain;
        $meta['domain_changed_at'] = date('c');
        $panelOk = true;
        $panelError = 'Saved locally (aaPanel offline) — DNS still required';
    }

    $label = (string) $svc['label'];
    // Refresh label: "Plan @ domain"
    if (preg_match('/^(.+?)\s+@\s+/', $label, $m)) {
        $label = $m[1] . ' @ ' . $newDomain;
    } else {
        $label = $label . ' @ ' . $newDomain;
    }

    if ($panelOk) {
        $meta['error'] = null;
    } elseif ($panelError) {
        $meta['error'] = $panelError;
    }

    try {
        ab_db()->prepare(
            'UPDATE customer_services SET domain_name = ?, label = ?, meta_json = ?, status = ? WHERE id = ? AND customer_id = ?'
        )->execute([
            $newDomain,
            $label,
            json_encode($meta),
            $panelOk ? 'active' : (string) $svc['status'],
            $serviceId,
            $customerId,
        ]);
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Could not save domain change'];
    }

    if (function_exists('ab_notify')) {
        ab_notify(
            $customerId,
            $panelOk ? 'Domain connected — ' . $newDomain : 'Domain saved — finish DNS',
            $panelOk
                ? 'Point DNS A records for ' . $newDomain . ' to ' . ab_aapanel_server_ip() . '. SSL after DNS propagates.'
                : ('Domain saved but server bind failed: ' . ($panelError ?? '')),
            'hosting',
            'hosting'
        );
    }

    return [
        'ok' => $panelOk,
        'error' => $panelOk ? null : $panelError,
        'domain' => $newDomain,
        'dns' => ab_aapanel_dns_records_for_domain($newDomain),
        'partial' => !$panelOk && $meta['domain'] === $newDomain,
    ];
}

/**
 * Connectivity test without requiring API key (TCP/TLS + HTTP reachability).
 *
 * @return array{ok:bool,steps:list<array{name:string,ok:bool,detail:string}>,summary:string}
 */
function ab_aapanel_probe_network(): array
{
    $cfg = ab_aapanel_config();
    $steps = [];
    $url = $cfg['url'];

    if ($url === '') {
        return [
            'ok' => false,
            'steps' => [['name' => 'config', 'ok' => false, 'detail' => 'aapanel.url missing']],
            'summary' => 'Configure aapanel.url first',
        ];
    }

    $parts = parse_url($url);
    $host = (string) ($parts['host'] ?? '');
    $port = (int) ($parts['port'] ?? (($parts['scheme'] ?? 'https') === 'https' ? 443 : 80));
    $scheme = (string) ($parts['scheme'] ?? 'https');

    // DNS
    $ips = [];
    if ($host !== '') {
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $r) {
                if (!empty($r['ip'])) {
                    $ips[] = $r['ip'];
                }
                if (!empty($r['ipv6'])) {
                    $ips[] = $r['ipv6'];
                }
            }
        }
        if ($ips === []) {
            $resolved = gethostbynamel($host);
            if (is_array($resolved)) {
                $ips = $resolved;
            }
        }
    }
    $steps[] = [
        'name' => 'dns',
        'ok' => $ips !== [],
        'detail' => $ips !== [] ? ($host . ' → ' . implode(', ', $ips)) : "Cannot resolve host: {$host}",
    ];

    // TCP connect
    $tcpOk = false;
    $tcpDetail = '';
    if ($host !== '') {
        $errno = 0;
        $errstr = '';
        $t0 = microtime(true);
        $fp = @fsockopen($host, $port, $errno, $errstr, 8);
        $ms = (int) round((microtime(true) - $t0) * 1000);
        if ($fp) {
            $tcpOk = true;
            $tcpDetail = "TCP {$host}:{$port} open ({$ms}ms)";
            fclose($fp);
        } else {
            $tcpDetail = "TCP {$host}:{$port} failed: {$errstr} ({$errno})";
        }
    }
    $steps[] = ['name' => 'tcp', 'ok' => $tcpOk, 'detail' => $tcpDetail];

    // HTTPS GET panel root (no auth)
    $httpOk = false;
    $httpDetail = '';
    $ch = curl_init($url . '/');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => $cfg['verify_ssl'],
        CURLOPT_SSL_VERIFYHOST => $cfg['verify_ssl'] ? 2 : 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_NOBODY => false,
        CURLOPT_USERAGENT => 'ArmorbulletHost-aaPanel-Probe/1.0',
    ]);
    $raw = curl_exec($ch);
    $cerr = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $primaryIp = (string) curl_getinfo($ch, CURLINFO_PRIMARY_IP);
    $total = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
    curl_close($ch);

    if ($raw !== false && $code > 0) {
        $httpOk = $code < 500;
        $httpDetail = sprintf(
            'HTTP %d from %s in %.2fs (panel UI reachable%s)',
            $code,
            $primaryIp !== '' ? $primaryIp : $host,
            $total,
            $code === 200 || $code === 302 || $code === 401 || $code === 403 ? '' : ''
        );
    } else {
        $httpDetail = 'HTTP request failed: ' . ($cerr ?: 'unknown');
    }
    $steps[] = ['name' => 'https', 'ok' => $httpOk, 'detail' => $httpDetail];

    // API auth test if key present
    if ($cfg['api_key'] !== '') {
        $api = ab_aapanel_get_system_total();
        $steps[] = [
            'name' => 'api_auth',
            'ok' => !empty($api['ok']),
            'detail' => !empty($api['ok'])
                ? ('API OK — ' . ab_aapanel_summarize_system($api['data'] ?? []) . ' (' . ($api['latency_ms'] ?? 0) . 'ms)')
                : ('API failed: ' . ($api['error'] ?? 'unknown')),
        ];
    } else {
        $steps[] = [
            'name' => 'api_auth',
            'ok' => false,
            'detail' => 'Skipped — set aapanel.api_key in config.php after enabling API in aaPanel',
        ];
    }

    $networkOk = $ips !== [] && $tcpOk && $httpOk;
    $apiOk = $cfg['api_key'] !== '' && !empty(end($steps)['ok']);
    $ok = $networkOk && ($cfg['api_key'] === '' ? true : $apiOk);

    if ($cfg['api_key'] === '' && $networkOk) {
        $summary = 'Server is reachable. Add API key + whitelist this machine IP to complete auth test.';
        $ok = true; // network pass counts as partial success
    } elseif ($ok) {
        $summary = 'aaPanel connection looks good (network + API).';
    } elseif ($networkOk && !$apiOk) {
        $summary = 'Panel is up, but API auth failed — check API key and IP whitelist.';
        $ok = false;
    } else {
        $summary = 'Cannot reach aaPanel — check URL, firewall, and that the panel is running.';
    }

    return ['ok' => $ok, 'steps' => $steps, 'summary' => $summary, 'url' => $url, 'scheme' => $scheme];
}

/**
 * System totals — classic aaPanel endpoint.
 * Path used by BT/aaPanel: /system?action=GetSystemTotal
 */
function ab_aapanel_get_system_total(): array
{
    // Some builds use /system?action=GetSystemTotal as query; we POST to /system with action=
    return ab_aapanel_request('/system?action=GetSystemTotal', []);
}

/**
 * Alternate: list sites (proves deeper API access).
 */
function ab_aapanel_get_sites(int $limit = 5): array
{
    return ab_aapanel_request('/data?action=getData', [
        'table' => 'sites',
        'limit' => $limit,
        'p' => 1,
        'search' => '',
        'type' => '-1',
    ]);
}

/** Download remote file onto the server (aaPanel). */
function ab_aapanel_download_file(string $url, string $savePath, string $filename = ''): array
{
    $params = [
        'url' => $url,
        'path' => $savePath,
    ];
    if ($filename !== '') {
        $params['filename'] = $filename;
    }
    return ab_aapanel_request('/files?action=DownloadFile', $params, ['timeout' => 300]);
}

/** Unzip archive on server. */
function ab_aapanel_unzip(string $zipFile, string $destDir): array
{
    return ab_aapanel_request('/files?action=UnZip', [
        'sfile' => $zipFile,
        'dfile' => $destDir,
        'type' => 'zip',
        'coding' => 'UTF-8',
        'password' => '',
    ], ['timeout' => 180]);
}

/** Run shell command on server (use carefully). */
function ab_aapanel_exec(string $command): array
{
    // Common BT endpoints
    $res = ab_aapanel_request('/files?action=ExecShell', [
        'shell' => $command,
        'path' => '/tmp',
    ], ['timeout' => 180]);
    if (!empty($res['ok'])) {
        return $res;
    }
    return ab_aapanel_request('/ajax?action=execShell', [
        'shell' => $command,
    ], ['timeout' => 180]);
}

/**
 * @param mixed $data
 */
function ab_aapanel_summarize_system($data): string
{
    if (!is_array($data)) {
        return 'connected';
    }
    // Response may nest under msg or be flat
    $src = $data;
    if (isset($data['msg']) && is_array($data['msg'])) {
        $src = $data['msg'];
    }
    $bits = [];
    foreach (['system', 'version', 'panel_version', 'memTotal', 'cpuNum', 'time'] as $k) {
        if (isset($src[$k]) && is_scalar($src[$k])) {
            $bits[] = $k . '=' . $src[$k];
        }
    }
    if (isset($data['msg']) && is_string($data['msg']) && $bits === []) {
        return mb_substr($data['msg'], 0, 120);
    }
    return $bits !== [] ? implode(', ', $bits) : 'JSON OK';
}
