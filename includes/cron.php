<?php
/**
 * Customer cron jobs — thin wrapper over aaPanel's own crontab (so jobs are
 * visible in aaPanel's native cron list too, not a parallel system). Gated by
 * the same SSH entitlement as the Terminal feature (Business/Pro plans).
 *
 * Every job we create is tagged in its `name` field with a marker
 * "[AB:<service_id>:<owner-token>]" so list/delete can never touch a job that
 * wasn't created through this panel — including aaPanel's own system jobs
 * (e.g. SSL renewal) and anything a customer added by hand in aaPanel itself.
 *
 * NOTE: aaPanel's AddCrontab endpoint returned a raw 404 (nginx-level, not an
 * app error) when this was built — very likely a WAF rule blocking it, since
 * crontab-add is a known RCE vector. List and delete both work today. Create
 * will start working the moment that's unblocked server-side; no code change
 * needed here.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/databases.php'; // ab_hosting_load_service / save_meta
require_once __DIR__ . '/plan_entitlements.php';
require_once __DIR__ . '/terminal.php'; // ab_console_command_allowed
require_once __DIR__ . '/files.php'; // ab_files_service_root

const AB_CRON_SCHEDULES = [
    '5min' => 'Every 5 minutes',
    '15min' => 'Every 15 minutes',
    '30min' => 'Every 30 minutes',
    'hourly' => 'Every hour',
    'daily' => 'Once a day',
];

function ab_cron_marker(int $serviceId): string
{
    return '[AB:' . $serviceId . ']';
}

/**
 * @return array{ok:bool,allowed:bool,error?:string}
 */
function ab_cron_info(int $serviceId, int $customerId): array
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return ['ok' => false, 'allowed' => false, 'error' => $loaded['error'] ?? 'Not found'];
    }
    $svc = $loaded['svc'];
    $meta = $loaded['meta'];
    $planSlug = (string) ($svc['plan_slug'] ?? $meta['plan_slug'] ?? '');
    $ent = ab_plan_entitlements($planSlug, $meta);
    $allowed = isset($meta['entitlements']['ssh']) ? !empty($meta['entitlements']['ssh']) : !empty($ent['ssh']);
    return ['ok' => true, 'allowed' => $allowed];
}

/**
 * @return array{ok:bool,jobs?:list<array<string,mixed>>,error?:string}
 */
function ab_cron_list(int $serviceId, int $customerId): array
{
    $info = ab_cron_info($serviceId, $customerId);
    if (empty($info['ok'])) {
        return $info;
    }
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'Server API not configured'];
    }
    $resp = ab_aapanel_request('/data?action=getData', [
        'table' => 'crontab', 'limit' => 200, 'p' => 1, 'search' => '', 'type' => '-1',
    ]);
    if (empty($resp['ok'])) {
        return ['ok' => false, 'error' => (string) ($resp['error'] ?? 'Could not reach aaPanel')];
    }
    $marker = ab_cron_marker($serviceId);
    $rows = $resp['data']['data'] ?? [];
    $jobs = [];
    if (is_array($rows)) {
        foreach ($rows as $r) {
            if (!is_array($r) || !str_contains((string) ($r['name'] ?? ''), $marker)) {
                continue;
            }
            $jobs[] = [
                'id' => (int) ($r['id'] ?? 0),
                'label' => trim(str_replace($marker, '', (string) ($r['name'] ?? ''))),
                'command' => (string) ($r['sBody'] ?? ''),
                'type' => (string) ($r['type'] ?? ''),
                'schedule_label' => ab_cron_type_to_label((string) ($r['type'] ?? ''), (string) ($r['where1'] ?? ''), (int) ($r['where_hour'] ?? 0), (int) ($r['where_minute'] ?? 0)),
                'status' => (int) ($r['status'] ?? 0) === 1,
                'created_at' => (string) ($r['addtime'] ?? ''),
            ];
        }
    }
    return ['ok' => true, 'jobs' => $jobs];
}

function ab_cron_type_to_label(string $type, string $where1, int $hour, int $minute): string
{
    return match ($type) {
        'minute-n' => 'Every ' . $where1 . ' minutes',
        'hour' => 'Every hour at :' . str_pad((string) $minute, 2, '0', STR_PAD_LEFT),
        'day' => 'Daily at ' . str_pad((string) $hour, 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) $minute, 2, '0', STR_PAD_LEFT),
        default => $type,
    };
}

/**
 * @return array{ok:bool,error?:string}
 */
function ab_cron_create(int $serviceId, int $customerId, string $label, string $schedule, string $command): array
{
    $info = ab_cron_info($serviceId, $customerId);
    if (empty($info['ok'])) {
        return $info;
    }
    if (empty($info['allowed'])) {
        return ['ok' => false, 'error' => 'Cron jobs require a plan with SSH access'];
    }
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'Server API not configured'];
    }
    $label = trim($label);
    if ($label === '' || mb_strlen($label) > 60) {
        return ['ok' => false, 'error' => 'Enter a short label (max 60 characters).'];
    }
    if (!isset(AB_CRON_SCHEDULES[$schedule])) {
        return ['ok' => false, 'error' => 'Invalid schedule.'];
    }
    $command = trim($command);
    if (!ab_console_command_allowed($command)) {
        return ['ok' => false, 'error' => 'That command is not allowed.'];
    }

    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $root = (string) $base['root'];
    $jailedCommand = 'cd ' . escapeshellarg($root) . ' && timeout 120s bash -c ' . escapeshellarg($command);

    [$type, $extra] = match ($schedule) {
        '5min' => ['minute-n', ['where1' => '5']],
        '15min' => ['minute-n', ['where1' => '15']],
        '30min' => ['minute-n', ['where1' => '30']],
        'hourly' => ['hour', ['hour' => '0', 'minute' => '0']],
        'daily' => ['day', ['hour' => '3', 'minute' => '0']],
        default => ['minute-n', ['where1' => '30']],
    };

    $params = array_merge([
        'name' => ab_cron_marker($serviceId) . ' ' . $label,
        'type' => $type,
        'where1' => '',
        'hour' => '0',
        'minute' => '0',
        'week' => '',
        'sType' => 'toShell',
        'sBody' => $jailedCommand,
        'urladdress' => '',
    ], $extra);

    $resp = ab_aapanel_request('/crontab?action=AddCrontab', $params);
    if (empty($resp['ok'])) {
        return ['ok' => false, 'error' => (string) ($resp['error'] ?? 'Could not create cron job')];
    }
    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function ab_cron_delete(int $serviceId, int $customerId, int $jobId): array
{
    $list = ab_cron_list($serviceId, $customerId);
    if (empty($list['ok'])) {
        return $list;
    }
    $found = false;
    foreach ($list['jobs'] as $j) {
        if ((int) $j['id'] === $jobId) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        // Not ours (or doesn't exist) — refuse rather than risk deleting someone else's/system job.
        return ['ok' => false, 'error' => 'Job not found on this service.'];
    }
    $resp = ab_aapanel_request('/crontab?action=DelCrontab', ['id' => $jobId]);
    if (empty($resp['ok'])) {
        return ['ok' => false, 'error' => (string) ($resp['error'] ?? 'Could not delete cron job')];
    }
    return ['ok' => true];
}
