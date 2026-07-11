<?php
/**
 * Plan-based hosting entitlements (what each paid plan may use).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * @return array<string,mixed>|null
 */
function ab_plan_by_slug(string $slug): ?array
{
    $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?? '';
    if ($slug === '') {
        return null;
    }
    foreach (ab_fetch_active_plans() as $p) {
        if ((string) $p['slug'] === $slug) {
            return $p;
        }
    }
    try {
        $st = ab_db()->prepare('SELECT * FROM plans WHERE slug = ? LIMIT 1');
        $st->execute([$slug]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        $features = json_decode((string) ($row['features_json'] ?? '[]'), true);
        $row['features'] = is_array($features) ? $features : [];
        return $row;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Resolve entitlements for a plan (DB row + config defaults + plan overrides).
 *
 * @param array<string,mixed>|null $ctx optional: plan_slug, plan_id, features from invoice meta
 * @return array{
 *   plan_slug:string,
 *   plan_name:string,
 *   disk_gb:int,
 *   bandwidth_tb:float,
 *   websites:int,
 *   email_accounts:int,
 *   db_slots:int,
 *   create_ftp:bool,
 *   create_db:bool,
 *   auto_ssl:bool,
 *   ssh:bool,
 *   staging:bool,
 *   priority_support:bool,
 *   php_version:string,
 *   features:list<string>
 * }
 */
function ab_plan_entitlements(?string $planSlug = null, ?array $ctx = null): array
{
    $cfg = ab_config();
    $aa = $cfg['aapanel'] ?? [];
    $defaults = [
        'create_ftp' => array_key_exists('create_ftp', $aa) ? (bool) $aa['create_ftp'] : true,
        'create_db' => array_key_exists('create_db', $aa) ? (bool) $aa['create_db'] : true,
        'auto_ssl' => array_key_exists('auto_ssl', $aa) ? (bool) $aa['auto_ssl'] : true,
        'php_version' => (string) ($aa['php_version'] ?? '82'),
    ];

    // Plan-tier overrides (when slug known)
    $tierMap = [
        'starter' => [
            'create_ftp' => true,
            'create_db' => true,
            'auto_ssl' => true,
            'ssh' => false,
            'staging' => false,
            'priority_support' => false,
            'php_version' => '81',
        ],
        'business' => [
            'create_ftp' => true,
            'create_db' => true,
            'auto_ssl' => true,
            'ssh' => true,
            'staging' => true,
            'priority_support' => true,
            'php_version' => '82',
        ],
        'pro' => [
            'create_ftp' => true,
            'create_db' => true,
            'auto_ssl' => true,
            'ssh' => true,
            'staging' => true,
            'priority_support' => true,
            'php_version' => '84',
        ],
    ];

    $slug = $planSlug ?? (string) ($ctx['plan_slug'] ?? $ctx['slug'] ?? '');
    $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug)) ?? '';
    $plan = $slug !== '' ? ab_plan_by_slug($slug) : null;

    $features = [];
    if ($plan && !empty($plan['features']) && is_array($plan['features'])) {
        $features = $plan['features'];
    } elseif (!empty($ctx['features']) && is_array($ctx['features'])) {
        $features = $ctx['features'];
    }

    $featLower = array_map(static fn ($f) => strtolower((string) $f), $features);
    $hasFeat = static function (string $needle) use ($featLower): bool {
        foreach ($featLower as $f) {
            if (str_contains($f, $needle)) {
                return true;
            }
        }
        return false;
    };

    $tier = $tierMap[$slug] ?? [];

    // Base from config defaults, then tier, then feature flags from plan JSON
    $createFtp = $tier['create_ftp'] ?? $defaults['create_ftp'];
    $createDb = $tier['create_db'] ?? $defaults['create_db'];
    $autoSsl = $tier['auto_ssl'] ?? $defaults['auto_ssl'];
    $ssh = $tier['ssh'] ?? false;
    $staging = $tier['staging'] ?? false;
    $priority = $tier['priority_support'] ?? false;
    $php = (string) ($tier['php_version'] ?? $defaults['php_version']);

    // Feature text can force things on (e.g. "Free SSL", "SSH access")
    if ($hasFeat('ssl')) {
        $autoSsl = true;
    }
    if ($hasFeat('ssh')) {
        $ssh = true;
    }
    if ($hasFeat('staging')) {
        $staging = true;
    }
    if ($hasFeat('priority')) {
        $priority = true;
    }
    if ($hasFeat('ftp')) {
        $createFtp = true;
    }

    // DB slots from plan: 0 = no DB
    $dbSlots = $plan ? (int) ($plan['db_slots'] ?? 1) : 1;
    if ($dbSlots < 1) {
        $createDb = false;
    }

    // Global config can still force defaults true as user requested
    if (!empty($aa['create_ftp'])) {
        $createFtp = true;
    }
    if (!empty($aa['create_db']) && $dbSlots >= 1) {
        $createDb = true;
    }
    if (!empty($aa['auto_ssl'])) {
        $autoSsl = true;
    }

    return [
        'plan_slug' => $slug !== '' ? $slug : 'custom',
        'plan_name' => $plan ? (string) $plan['name'] : ($slug !== '' ? $slug : 'Hosting'),
        'disk_gb' => $plan ? (int) ($plan['disk_gb'] ?? 10) : 10,
        'bandwidth_tb' => $plan ? (float) ($plan['bandwidth_tb'] ?? 1) : 1.0,
        'websites' => $plan ? max(1, (int) ($plan['websites'] ?? 1)) : 1,
        'email_accounts' => $plan ? (int) ($plan['email_accounts'] ?? 5) : 5,
        'db_slots' => max(0, $dbSlots),
        'create_ftp' => $createFtp,
        'create_db' => $createDb,
        'auto_ssl' => $autoSsl,
        'ssh' => $ssh,
        'staging' => $staging,
        'priority_support' => $priority,
        'php_version' => $php,
        'features' => array_values(array_map('strval', $features)),
    ];
}
