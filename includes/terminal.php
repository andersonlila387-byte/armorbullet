<?php
/**
 * Plan-gated console / SSH info (T11).
 * Full interactive SSH is via customer SSH client; we provide credentials guide + jailed command runner.
 */
declare(strict_types=1);

require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/plan_entitlements.php';
require_once __DIR__ . '/databases.php';

/**
 * @return array{ok:bool,allowed:bool,ssh?:bool,server_ip?:string,user?:string,path?:string,domain?:string,error?:string,hint?:string}
 */
function ab_ssh_info(int $serviceId, int $customerId): array
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return ['ok' => false, 'allowed' => false, 'error' => $loaded['error'] ?? 'Not found'];
    }
    $svc = $loaded['svc'];
    $meta = $loaded['meta'];
    $planSlug = (string) ($svc['plan_slug'] ?? $meta['plan_slug'] ?? '');
    $ent = ab_plan_entitlements($planSlug, $meta);
    if (isset($meta['entitlements']['ssh'])) {
        $ssh = !empty($meta['entitlements']['ssh']);
    } else {
        $ssh = !empty($ent['ssh']);
    }

    $ftp = is_array($meta['ftp'] ?? null) ? $meta['ftp'] : null;
    $path = (string) ($meta['path'] ?? '');
    $domain = (string) ($svc['domain_name'] ?? $meta['domain'] ?? '');

    return [
        'ok' => true,
        'allowed' => $ssh,
        'ssh' => $ssh,
        'server_ip' => ab_aapanel_server_ip(),
        'user' => (string) ($ftp['user'] ?? 'www'),
        'ftp_password' => $ftp['password'] ?? null,
        'path' => $path,
        'domain' => $domain,
        'port' => 22,
        'hint' => $ssh
            ? 'SSH is enabled on your plan. Use an SFTP/SSH client, or run jailed commands below.'
            : 'SSH is not included on this plan (Starter). Upgrade for shell access.',
    ];
}

/**
 * Block obviously dangerous shell fragments.
 */
function ab_console_command_allowed(string $cmd): bool
{
    $cmd = trim($cmd);
    if ($cmd === '' || strlen($cmd) > 500) {
        return false;
    }
    // No chaining to other hosts, no pipe to shell interpreters as primary abuse
    $blocked = [
        'rm -rf /', 'mkfs', ':(){', 'dd if=', '>/dev/sd', 'shutdown', 'reboot',
        'passwd', 'useradd', 'userdel', 'chmod 777 /', 'curl | sh', 'wget | sh',
        'curl|sh', 'wget|sh', 'bash -i', '/etc/shadow', 'iptables',
    ];
    $lower = strtolower($cmd);
    foreach ($blocked as $b) {
        if (str_contains($lower, strtolower($b))) {
            return false;
        }
    }
    // Disallow absolute system paths outside site in first token of rm -rf
    if (preg_match('/\brm\s+(-[a-zA-Z]*f[a-zA-Z]*\s+|).*\/(etc|boot|usr|bin|sbin|var\/lib)\b/i', $cmd)) {
        return false;
    }
    return true;
}

/**
 * Run one command jailed to project root (requires SSH entitlement).
 *
 * @return array{ok:bool,output?:string,error?:string}
 */
function ab_console_run(int $serviceId, int $customerId, string $command): array
{
    $info = ab_ssh_info($serviceId, $customerId);
    if (empty($info['ok'])) {
        return $info;
    }
    if (empty($info['allowed'])) {
        return ['ok' => false, 'error' => 'Console requires a plan with SSH access'];
    }
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'Server API not configured'];
    }
    $command = trim($command);
    if (!ab_console_command_allowed($command)) {
        return ['ok' => false, 'error' => 'Command not allowed'];
    }

    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $root = (string) $base['root'];
    $rootEsc = escapeshellarg($root);

    // Jail: cd to project, limited PATH, timeout
    $inner = 'set -e; cd ' . $rootEsc . '; export PATH="/usr/local/bin:/usr/bin:/bin"; '
        . 'export HOME=' . $rootEsc . '; '
        . 'timeout 30s bash -c ' . escapeshellarg($command) . ' 2>&1; echo; echo AB_CONSOLE_EXIT:$?';

    $res = ab_aapanel_exec($inner);
    $raw = $res['data'] ?? $res;
    $text = is_string($raw) ? $raw : json_encode($raw, JSON_PRETTY_PRINT);
    if (is_array($raw)) {
        if (isset($raw['msg']) && is_string($raw['msg'])) {
            $text = $raw['msg'];
        } elseif (isset($raw['data']) && is_string($raw['data'])) {
            $text = $raw['data'];
        }
    }

    // Audit trail (last 20 commands)
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (!empty($loaded['ok'])) {
        $meta = $loaded['meta'];
        $audit = is_array($meta['console_audit'] ?? null) ? $meta['console_audit'] : [];
        array_unshift($audit, [
            'at' => date('c'),
            'cmd' => mb_substr($command, 0, 200),
        ]);
        $meta['console_audit'] = array_slice($audit, 0, 20);
        ab_hosting_save_meta($serviceId, $customerId, $meta);
    }

    return [
        'ok' => true,
        'output' => (string) $text,
        'message' => 'Command finished',
    ];
}
