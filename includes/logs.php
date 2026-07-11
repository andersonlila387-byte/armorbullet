<?php
/**
 * Project logs — app process + web access/error (T10).
 */
declare(strict_types=1);

require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/nodejs.php';
require_once __DIR__ . '/python.php';
require_once __DIR__ . '/golang.php';

/**
 * @return array{ok:bool,log?:string,source?:string,error?:string}
 */
function ab_logs_fetch(int $serviceId, int $customerId, string $source = 'app', int $lines = 100): array
{
    $source = strtolower(preg_replace('/[^a-z]/', '', $source) ?? 'app');
    $lines = max(20, min(500, $lines));

    $project = ab_project_get($serviceId, $customerId);
    if (!$project) {
        return ['ok' => false, 'error' => 'Project not found'];
    }
    $stack = (string) ($project['stack'] ?? 'php');
    $domain = (string) ($project['domain'] ?? '');
    $meta = is_array($project['meta'] ?? null) ? $project['meta'] : [];
    $siteName = (string) ($meta['site_name'] ?? $domain);
    if ($siteName === '') {
        $siteName = basename((string) ($project['path'] ?? $meta['path'] ?? 'site'));
    }

    if ($source === 'app') {
        if ($stack === 'nodejs') {
            $r = ab_node_logs($serviceId, $customerId, $lines);
            return ['ok' => !empty($r['ok']), 'log' => (string) ($r['log'] ?? ''), 'source' => 'app:node'];
        }
        if ($stack === 'python') {
            $r = ab_python_logs($serviceId, $customerId, $lines);
            return ['ok' => !empty($r['ok']), 'log' => (string) ($r['log'] ?? ''), 'source' => 'app:python'];
        }
        if ($stack === 'golang') {
            $r = ab_go_logs($serviceId, $customerId, $lines);
            return ['ok' => !empty($r['ok']), 'log' => (string) ($r['log'] ?? ''), 'source' => 'app:go'];
        }
        // PHP / WP — site error log if present
        $source = 'error';
    }

    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'Log server not configured'];
    }

    $logFile = match ($source) {
        'access' => '/www/wwwlogs/' . $siteName . '.log',
        'error' => '/www/wwwlogs/' . $siteName . '.error.log',
        default => '/www/wwwlogs/' . $siteName . '.log',
    };

    // Also try domain-based names
    $altAccess = $domain !== '' ? '/www/wwwlogs/' . $domain . '.log' : '';
    $altError = $domain !== '' ? '/www/wwwlogs/' . $domain . '.error.log' : '';
    $siteErrorLog = rtrim((string) ($project['path'] ?? $meta['path'] ?? ''), '/') . '/error_log';

    $n = $lines;
    $paths = $source === 'error'
        ? array_values(array_filter([$logFile, $altError, $siteErrorLog !== '/error_log' ? $siteErrorLog : '']))
        : array_values(array_filter([$logFile, $altAccess]));

    $pathsEsc = implode(' ', array_map('escapeshellarg', $paths));
    $cmd = 'for f in ' . $pathsEsc . '; do '
        . 'if [ -f "$f" ]; then echo "=== $f ==="; tail -n ' . $n . ' "$f"; echo AB_LOG_OK; exit 0; fi; '
        . 'done; '
        . 'echo "(no log file found for this site yet)"; echo AB_LOG_EMPTY';

    $res = ab_aapanel_exec($cmd);
    $raw = $res['data'] ?? $res;
    $text = is_string($raw) ? $raw : json_encode($raw, JSON_PRETTY_PRINT);
    if (is_array($raw)) {
        if (isset($raw['msg']) && is_string($raw['msg'])) {
            $text = $raw['msg'];
        } elseif (isset($raw['data']) && is_string($raw['data'])) {
            $text = $raw['data'];
        }
    }

    return [
        'ok' => true,
        'log' => (string) $text,
        'source' => $source,
    ];
}

/**
 * Combined: app + last access lines for overview.
 */
function ab_logs_combined(int $serviceId, int $customerId, int $lines = 60): array
{
    $app = ab_logs_fetch($serviceId, $customerId, 'app', $lines);
    $access = ab_logs_fetch($serviceId, $customerId, 'access', (int) max(20, $lines / 2));
    $parts = [];
    $parts[] = "----- APP / PROCESS -----\n" . ($app['log'] ?? '(empty)');
    $parts[] = "\n----- WEB ACCESS -----\n" . ($access['log'] ?? '(empty)');
    return [
        'ok' => true,
        'log' => implode("\n", $parts),
        'source' => 'combined',
    ];
}
