<?php
/**
 * Customer databases — list / create up to plan db_slots / reset password (T5).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/plan_entitlements.php';

/**
 * Load hosting service row + meta.
 * @return array{ok:bool,svc?:array,meta?:array,error?:string}
 */
function ab_hosting_load_service(int $serviceId, int $customerId): array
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
    return ['ok' => true, 'svc' => $svc, 'meta' => $meta];
}

function ab_hosting_save_meta(int $serviceId, int $customerId, array $meta): bool
{
    try {
        ab_db()->prepare('UPDATE customer_services SET meta_json = ? WHERE id = ? AND customer_id = ?')
            ->execute([json_encode($meta), $serviceId, $customerId]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Normalize all DBs for a service into one list.
 *
 * @return list<array{key:string,name:string,user:string,password:string,label:string,created_at:?string,primary:bool}>
 */
function ab_hosting_databases_from_meta(array $meta): array
{
    $out = [];
    $seen = [];

    // Unified list preferred
    if (!empty($meta['databases']) && is_array($meta['databases'])) {
        foreach ($meta['databases'] as $i => $db) {
            if (!is_array($db) || empty($db['name'])) {
                continue;
            }
            $name = (string) $db['name'];
            if (isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $out[] = [
                'key' => (string) ($db['key'] ?? ('db' . $i)),
                'name' => $name,
                'user' => (string) ($db['user'] ?? $name),
                'password' => (string) ($db['password'] ?? ''),
                'label' => (string) ($db['label'] ?? $name),
                'created_at' => isset($db['created_at']) ? (string) $db['created_at'] : null,
                'primary' => !empty($db['primary']) || $i === 0,
            ];
        }
    }

    // Legacy primary
    if (!empty($meta['database']) && is_array($meta['database']) && !empty($meta['database']['name'])) {
        $name = (string) $meta['database']['name'];
        if (!isset($seen[$name])) {
            $seen[$name] = true;
            array_unshift($out, [
                'key' => 'primary',
                'name' => $name,
                'user' => (string) ($meta['database']['user'] ?? $name),
                'password' => (string) ($meta['database']['password'] ?? ''),
                'label' => (string) ($meta['database']['label'] ?? 'Primary'),
                'created_at' => isset($meta['database']['created_at']) ? (string) $meta['database']['created_at'] : null,
                'primary' => true,
            ]);
        }
    }

    // Legacy extras
    if (!empty($meta['databases_extra']) && is_array($meta['databases_extra'])) {
        foreach ($meta['databases_extra'] as $i => $db) {
            if (!is_array($db) || empty($db['name'])) {
                continue;
            }
            $name = (string) $db['name'];
            if (isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $out[] = [
                'key' => 'extra' . $i,
                'name' => $name,
                'user' => (string) ($db['user'] ?? $name),
                'password' => (string) ($db['password'] ?? ''),
                'label' => (string) ($db['label'] ?? ('Database ' . ($i + 2))),
                'created_at' => null,
                'primary' => false,
            ];
        }
    }

    return $out;
}

/**
 * Write unified databases list back into meta (+ keep primary/extra for older UI).
 *
 * @param list<array> $list
 */
function ab_hosting_databases_write_meta(array $meta, array $list): array
{
    $normalized = [];
    foreach ($list as $i => $db) {
        if (!is_array($db) || empty($db['name'])) {
            continue;
        }
        $normalized[] = [
            'key' => (string) ($db['key'] ?? ('db' . $i)),
            'name' => (string) $db['name'],
            'user' => (string) ($db['user'] ?? $db['name']),
            'password' => (string) ($db['password'] ?? ''),
            'label' => (string) ($db['label'] ?? $db['name']),
            'created_at' => $db['created_at'] ?? date('c'),
            'primary' => $i === 0 || !empty($db['primary']),
        ];
    }
    $meta['databases'] = $normalized;
    if ($normalized !== []) {
        $meta['database'] = [
            'name' => $normalized[0]['name'],
            'user' => $normalized[0]['user'],
            'password' => $normalized[0]['password'],
            'label' => $normalized[0]['label'],
            'created_at' => $normalized[0]['created_at'],
        ];
        $meta['databases_extra'] = array_slice(array_map(static function ($d) {
            return [
                'name' => $d['name'],
                'user' => $d['user'],
                'password' => $d['password'],
            ];
        }, $normalized), 1);
    }
    return $meta;
}

/**
 * @return array{ok:bool,error?:string,databases?:list,slots?:int,used?:int,remaining?:int,service_id?:int,label?:string}
 */
function ab_hosting_databases_info(int $serviceId, int $customerId): array
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return $loaded;
    }
    $svc = $loaded['svc'];
    $meta = $loaded['meta'];
    $planSlug = (string) ($svc['plan_slug'] ?? $meta['plan_slug'] ?? $meta['slug'] ?? '');
    $ent = ab_plan_entitlements($planSlug, $meta);
    $slots = max(0, (int) ($ent['db_slots'] ?? 0));
    // Entitlements stored at provision may be more accurate for sold plan
    if (isset($meta['entitlements']['db_slots'])) {
        $slots = max(0, (int) $meta['entitlements']['db_slots']);
    }
    $dbs = ab_hosting_databases_from_meta($meta);
    $used = count($dbs);
    return [
        'ok' => true,
        'service_id' => $serviceId,
        'label' => (string) ($svc['label'] ?? 'Hosting'),
        'domain' => (string) ($svc['domain_name'] ?? $meta['domain'] ?? ''),
        'databases' => $dbs,
        'slots' => $slots,
        'used' => $used,
        'remaining' => max(0, $slots - $used),
        'create_db' => $slots > 0 && !empty($ent['create_db']),
    ];
}

/**
 * Create a MySQL database if plan has remaining slots.
 *
 * @return array{ok:bool,error?:string,database?:array}
 */
function ab_hosting_database_create(int $serviceId, int $customerId, string $label = ''): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel is not configured'];
    }
    $info = ab_hosting_databases_info($serviceId, $customerId);
    if (empty($info['ok'])) {
        return $info;
    }
    if ((int) $info['remaining'] < 1) {
        return ['ok' => false, 'error' => 'No database slots left on this plan (' . (int) $info['used'] . '/' . (int) $info['slots'] . ')'];
    }

    $loaded = ab_hosting_load_service($serviceId, $customerId);
    $meta = $loaded['meta'];
    $list = ab_hosting_databases_from_meta($meta);
    $n = count($list) + 1;

    $base = 'd' . ab_aapanel_slug((string) $customerId . $serviceId . $n . bin2hex(random_bytes(2)), 12);
    $pass = ab_aapanel_random_password(14);
    $label = trim($label);
    if ($label === '') {
        $label = $n === 1 ? 'Primary' : ('Database ' . $n);
    }

    $created = ab_aapanel_add_database($base, $base, $pass, 'AB cust#' . $customerId . ' svc#' . $serviceId);
    if (empty($created['ok'])) {
        return ['ok' => false, 'error' => $created['error'] ?? 'Could not create database'];
    }

    $db = [
        'key' => 'db' . $n . '_' . substr(bin2hex(random_bytes(3)), 0, 6),
        'name' => (string) $created['database']['name'],
        'user' => (string) $created['database']['user'],
        'password' => (string) $created['database']['password'],
        'label' => mb_substr($label, 0, 40),
        'created_at' => date('c'),
        'primary' => $list === [],
    ];
    $list[] = $db;
    $meta = ab_hosting_databases_write_meta($meta, $list);
    if (!ab_hosting_save_meta($serviceId, $customerId, $meta)) {
        return ['ok' => false, 'error' => 'Database created on server but could not save credentials'];
    }

    return ['ok' => true, 'database' => $db];
}

/**
 * Reset password for a named DB belonging to this service.
 *
 * @return array{ok:bool,error?:string,password?:string}
 */
function ab_hosting_database_reset_password(int $serviceId, int $customerId, string $dbName): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel is not configured'];
    }
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return $loaded;
    }
    $meta = $loaded['meta'];
    $list = ab_hosting_databases_from_meta($meta);
    $idx = null;
    foreach ($list as $i => $db) {
        if ((string) $db['name'] === $dbName || (string) $db['key'] === $dbName) {
            $idx = $i;
            $dbName = (string) $db['name'];
            break;
        }
    }
    if ($idx === null) {
        return ['ok' => false, 'error' => 'Database not found on this service'];
    }

    $newPass = ab_aapanel_random_password(14);
    $res = ab_aapanel_set_database_password($dbName, $newPass);
    if (empty($res['ok'])) {
        return ['ok' => false, 'error' => $res['error'] ?? 'Password reset failed on server'];
    }

    $list[$idx]['password'] = $newPass;
    $meta = ab_hosting_databases_write_meta($meta, $list);
    ab_hosting_save_meta($serviceId, $customerId, $meta);

    return ['ok' => true, 'password' => $newPass, 'name' => $dbName];
}

/**
 * Find DB id on panel and set password.
 */
function ab_aapanel_set_database_password(string $name, string $password): array
{
    $name = trim($name);
    if ($name === '' || $password === '') {
        return ['ok' => false, 'error' => 'Missing name or password'];
    }

    // Prefer id lookup
    $found = ab_aapanel_find_database($name);
    $params = [
        'name' => $name,
        'password' => $password,
    ];
    if (!empty($found['id'])) {
        $params['id'] = (int) $found['id'];
    }

    $res = ab_aapanel_request('/database?action=ResDatabasePassword', $params);
    if (!empty($res['ok'])) {
        return $res;
    }

    // Alternate action names used by some BT builds
    $res2 = ab_aapanel_request('/database?action=SetupPassword', $params);
    if (!empty($res2['ok'])) {
        return $res2;
    }

    return [
        'ok' => false,
        'error' => $res['error'] ?? $res2['error'] ?? 'Could not change database password',
        'data' => $res['data'] ?? null,
    ];
}

/**
 * @return array{ok:bool,id?:int,name?:string,error?:string}
 */
function ab_aapanel_find_database(string $name): array
{
    $name = strtolower(trim($name));
    $res = ab_aapanel_request('/data?action=getData', [
        'table' => 'databases',
        'limit' => 200,
        'p' => 1,
        'search' => $name,
        'type' => '-1',
    ]);
    if (empty($res['ok'])) {
        return ['ok' => false, 'error' => $res['error'] ?? 'Could not list databases'];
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
        $n = strtolower((string) ($row['name'] ?? ''));
        if ($n === $name) {
            return [
                'ok' => true,
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? $name),
            ];
        }
    }
    return ['ok' => false, 'error' => 'Database not found on panel'];
}
