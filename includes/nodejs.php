<?php
/**
 * Node.js app stack — scaffold, env, build, PM2/nohup process control (T6).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/databases.php'; // ab_hosting_load_service / save_meta

function ab_node_process_name(int $serviceId): string
{
    return 'ab-s' . $serviceId;
}

/** Stable per-service app port (avoids collisions). */
function ab_node_default_port(int $serviceId): int
{
    $p = 10000 + ($serviceId % 50000);
    if ($p < 1024) {
        $p = 3000 + ($serviceId % 1000);
    }
    return min(65535, max(1024, $p));
}

/**
 * @return array{ok:bool,root?:string,project?:array,runtime?:array,error?:string}
 */
function ab_node_context(int $serviceId, int $customerId): array
{
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    /** @var array $project */
    $project = $base['project'];
    $meta = is_array($project['meta'] ?? null) ? $project['meta'] : [];
    $runtime = is_array($meta['runtime'] ?? null) ? $meta['runtime'] : [];
    if (empty($runtime['port'])) {
        $runtime['port'] = ab_node_default_port($serviceId);
    }
    if (empty($runtime['start_command'])) {
        $runtime['start_command'] = 'npm start';
    }
    if (empty($runtime['build_command'])) {
        $runtime['build_command'] = 'npm install';
    }
    if (!isset($runtime['env']) || !is_array($runtime['env'])) {
        $runtime['env'] = [];
    }
    return [
        'ok' => true,
        'root' => (string) $base['root'],
        'project' => $project,
        'runtime' => $runtime,
        'meta' => $meta,
    ];
}

/**
 * @param array<string,mixed> $runtime
 */
function ab_node_save_runtime(int $serviceId, int $customerId, array $runtime): bool
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return false;
    }
    $meta = $loaded['meta'];
    $meta['runtime'] = $runtime;
    $meta['stack'] = $meta['stack'] ?? 'nodejs';
    return ab_hosting_save_meta($serviceId, $customerId, $meta);
}

/**
 * Sanitize env map from form (KEY=value lines or array).
 *
 * @param mixed $raw
 * @return array<string,string>
 */
function ab_node_parse_env($raw): array
{
    $out = [];
    if (is_array($raw)) {
        foreach ($raw as $k => $v) {
            $k = (string) $k;
            if (is_array($v)) {
                // rows: [{key,value}]
                $kk = trim((string) ($v['key'] ?? $v['name'] ?? ''));
                $vv = (string) ($v['value'] ?? '');
                if ($kk !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $kk)) {
                    $out[$kk] = $vv;
                }
                continue;
            }
            $k = trim($k);
            if ($k !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $k)) {
                $out[$k] = (string) $v;
            }
        }
        return $out;
    }
    $text = (string) $raw;
    foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        // strip optional quotes
        if (
            (str_starts_with($v, '"') && str_ends_with($v, '"'))
            || (str_starts_with($v, "'") && str_ends_with($v, "'"))
        ) {
            $v = substr($v, 1, -1);
        }
        if ($k !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $k)) {
            $out[$k] = $v;
        }
    }
    return $out;
}

function ab_node_env_to_dotenv(array $env): string
{
    $lines = ['# Armorbullet managed — do not edit only on server'];
    foreach ($env as $k => $v) {
        $k = (string) $k;
        $v = (string) $v;
        if (preg_match('/[\s#"\']/', $v) || $v === '') {
            $lines[] = $k . '="' . addcslashes($v, "\\\"\n\r") . '"';
        } else {
            $lines[] = $k . '=' . $v;
        }
    }
    return implode("\n", $lines) . "\n";
}

/**
 * Write .env on server from runtime env + PORT.
 */
function ab_node_sync_dotenv(int $serviceId, int $customerId): array
{
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $env = is_array($runtime['env'] ?? null) ? $runtime['env'] : [];
    $env['PORT'] = (string) (int) ($runtime['port'] ?? ab_node_default_port($serviceId));
    $env['NODE_ENV'] = (string) ($env['NODE_ENV'] ?? 'production');

    $body = ab_node_env_to_dotenv($env);
    $path = $root . '/.env';
    ab_aapanel_request('/files?action=CreateFile', ['path' => $path]);
    $w = ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $path,
        'data' => $body,
        'encoding' => 'utf-8',
    ], ['timeout' => 60]);
    if (empty($w['ok'])) {
        return ['ok' => false, 'error' => 'Could not write .env: ' . ($w['error'] ?? '')];
    }
    return ['ok' => true, 'path' => $path, 'env' => $env];
}

/**
 * Save env vars from UI + sync .env.
 *
 * @param mixed $envInput
 */
function ab_node_save_env(int $serviceId, int $customerId, $envInput): array
{
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $runtime = $ctx['runtime'];
    $runtime['env'] = ab_node_parse_env($envInput);
    if (!ab_node_save_runtime($serviceId, $customerId, $runtime)) {
        return ['ok' => false, 'error' => 'Could not save env'];
    }
    $sync = ab_node_sync_dotenv($serviceId, $customerId);
    if (empty($sync['ok'])) {
        return $sync;
    }
    return ['ok' => true, 'env' => $runtime['env']];
}

/**
 * Update start/build/port settings.
 */
function ab_node_save_settings(int $serviceId, int $customerId, array $opts): array
{
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $runtime = $ctx['runtime'];
    if (isset($opts['start_command'])) {
        $cmd = trim((string) $opts['start_command']);
        // allow simple commands only
        if ($cmd !== '' && !preg_match('/[;&|`$<>]/', $cmd)) {
            $runtime['start_command'] = mb_substr($cmd, 0, 120);
        }
    }
    if (isset($opts['build_command'])) {
        $cmd = trim((string) $opts['build_command']);
        if ($cmd !== '' && !preg_match('/[;&|`$<>]/', $cmd)) {
            $runtime['build_command'] = mb_substr($cmd, 0, 120);
        }
    }
    if (isset($opts['port'])) {
        $port = (int) $opts['port'];
        if ($port >= 1024 && $port <= 65535) {
            $runtime['port'] = $port;
        }
    }
    if (!ab_node_save_runtime($serviceId, $customerId, $runtime)) {
        return ['ok' => false, 'error' => 'Could not save settings'];
    }
    ab_node_sync_dotenv($serviceId, $customerId);
    return ['ok' => true, 'runtime' => $runtime];
}

/**
 * Scaffold package.json + hello server if missing.
 */
function ab_node_scaffold(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $port = (int) ($runtime['port'] ?? ab_node_default_port($serviceId));
    $name = preg_replace('/[^a-z0-9\-]/', '-', strtolower((string) ($ctx['project']['display_name'] ?? 'app'))) ?: 'app';
    $name = trim($name, '-') ?: 'app';

    $pkgPath = $root . '/package.json';
    // Check if package.json exists via GetFileBody
    $existing = ab_aapanel_request('/files?action=GetFileBody', ['path' => $pkgPath]);
    $hasPkg = !empty($existing['ok']) && !empty($existing['data']);

    if (!$hasPkg) {
        $pkg = json_encode([
            'name' => $name,
            'version' => '1.0.0',
            'private' => true,
            'main' => 'server.js',
            'scripts' => [
                'start' => 'node server.js',
                'dev' => 'node server.js',
            ],
            'engines' => ['node' => '>=18'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        ab_aapanel_request('/files?action=CreateFile', ['path' => $pkgPath]);
        $w = ab_aapanel_request('/files?action=SaveFileBody', [
            'path' => $pkgPath,
            'data' => $pkg . "\n",
            'encoding' => 'utf-8',
        ], ['timeout' => 60]);
        if (empty($w['ok'])) {
            return ['ok' => false, 'error' => 'Could not write package.json'];
        }
    }

    $serverPath = $root . '/server.js';
    $srvCheck = ab_aapanel_request('/files?action=GetFileBody', ['path' => $serverPath]);
    $hasServer = !empty($srvCheck['ok']) && !empty($srvCheck['data']);
    if (!$hasServer) {
        $serverJs = <<<'JS'
const http = require('http');
const port = Number(process.env.PORT) || 3000;
const server = http.createServer((req, res) => {
  res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
  res.end(
    `<!doctype html><html><head><title>Node app</title></head>
    <body style="font-family:system-ui;padding:2rem">
    <h1>Node.js is running</h1>
    <p>Port <code>${port}</code> · Armorbullet Host</p>
    <p>Replace <code>server.js</code> or set your start command in the project panel.</p>
    </body></html>`
  );
});
server.listen(port, '0.0.0.0', () => {
  console.log('Listening on ' + port);
});
JS;
        ab_aapanel_request('/files?action=CreateFile', ['path' => $serverPath]);
        ab_aapanel_request('/files?action=SaveFileBody', [
            'path' => $serverPath,
            'data' => $serverJs,
            'encoding' => 'utf-8',
        ], ['timeout' => 60]);
    }

    ab_node_sync_dotenv($serviceId, $customerId);

    // Mark scaffolded
    $runtime['scaffolded_at'] = date('c');
    $runtime['port'] = $port;
    ab_node_save_runtime($serviceId, $customerId, $runtime);

    // Ensure stack is nodejs
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (!empty($loaded['ok'])) {
        $meta = $loaded['meta'];
        $meta['stack'] = 'nodejs';
        $meta['stack_set_at'] = $meta['stack_set_at'] ?? date('c');
        $meta['runtime'] = $runtime;
        ab_hosting_save_meta($serviceId, $customerId, $meta);
    }

    return [
        'ok' => true,
        'message' => $hasPkg
            ? 'Env synced. package.json already present.'
            : 'Created package.json + server.js scaffold.',
        'port' => $port,
        'had_package' => $hasPkg,
    ];
}

/**
 * Run build command (default npm install) in project root.
 */
function ab_node_build(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $build = (string) ($ctx['runtime']['build_command'] ?? 'npm install');
    if ($build === '' || preg_match('/[;&|`$<>]/', $build)) {
        $build = 'npm install';
    }
    ab_node_sync_dotenv($serviceId, $customerId);

    $cmd = 'cd ' . $root . ' && export NVM_DIR="$HOME/.nvm"; '
        . '[ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"; '
        . 'export PATH="/usr/local/bin:/usr/bin:$PATH"; '
        . $build . ' 2>&1; echo AB_NODE_BUILD_EXIT:$?';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $ok = !empty($res['ok']) && (
        str_contains($raw, 'AB_NODE_BUILD_EXIT:0')
        || str_contains($raw, 'added')
        || str_contains($raw, 'up to date')
        || str_contains(strtolower($raw), 'success')
    );

    $runtime = $ctx['runtime'];
    $runtime['last_build_at'] = date('c');
    $runtime['last_build_ok'] = $ok;
    ab_node_save_runtime($serviceId, $customerId, $runtime);

    if (!$ok && empty($res['ok'])) {
        return ['ok' => false, 'error' => $res['error'] ?? 'Build failed', 'raw' => $raw];
    }
    // Soft OK if shell ran (npm may print warnings)
    return [
        'ok' => true,
        'message' => 'Build finished: ' . $build,
        'detail' => mb_substr($raw, 0, 800),
        'strict_ok' => $ok,
    ];
}

/**
 * Start Node app (PM2 preferred, nohup fallback).
 */
function ab_node_start(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $port = (int) ($runtime['port'] ?? ab_node_default_port($serviceId));
    $start = (string) ($runtime['start_command'] ?? 'npm start');
    if ($start === '' || preg_match('/[;&|`$<>]/', $start)) {
        $start = 'npm start';
    }
    $name = ab_node_process_name($serviceId);
    ab_node_sync_dotenv($serviceId, $customerId);

    $rootEsc = escapeshellarg($root);
    $nameEsc = escapeshellarg($name);
    // Stop existing first
    $prep = 'export NVM_DIR="$HOME/.nvm"; [ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"; '
        . 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'cd ' . $rootEsc . '; '
        . 'set -a; [ -f .env ] && . ./.env; set +a; '
        . 'export PORT=' . $port . '; ';

    $cmd = $prep
        . 'if command -v pm2 >/dev/null 2>&1; then '
        . 'pm2 delete ' . $nameEsc . ' >/dev/null 2>&1; '
        . 'pm2 start bash --name ' . $nameEsc . ' --cwd ' . $rootEsc . ' -- -c ' . escapeshellarg('set -a; [ -f .env ] && . ./.env; set +a; export PORT=' . $port . '; exec ' . $start) . '; '
        . 'pm2 save >/dev/null 2>&1; '
        . 'echo AB_NODE_STARTED_PM2; '
        . 'else '
        . 'if [ -f .ab-node.pid ]; then kill $(cat .ab-node.pid) 2>/dev/null; fi; '
        . 'nohup bash -c ' . escapeshellarg('set -a; [ -f .env ] && . ./.env; set +a; export PORT=' . $port . '; ' . $start) . ' > .ab-node.log 2>&1 & echo $! > .ab-node.pid; '
        . 'echo AB_NODE_STARTED_NOHUP; '
        . 'fi';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $started = str_contains($raw, 'AB_NODE_STARTED_PM2') || str_contains($raw, 'AB_NODE_STARTED_NOHUP') || !empty($res['ok']);

    $runtime['process_name'] = $name;
    $runtime['last_start_at'] = date('c');
    $runtime['status'] = $started ? 'running' : 'unknown';
    $runtime['port'] = $port;
    ab_node_save_runtime($serviceId, $customerId, $runtime);

    if (!$started) {
        return ['ok' => false, 'error' => 'Start may have failed', 'raw' => mb_substr($raw, 0, 500)];
    }
    return [
        'ok' => true,
        'message' => 'App start requested on port ' . $port . ' (' . (str_contains($raw, 'PM2') ? 'pm2' : 'nohup') . ')',
        'port' => $port,
        'process' => $name,
    ];
}

function ab_node_stop(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = escapeshellarg(ab_node_process_name($serviceId));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 stop ' . $name . '; pm2 delete ' . $name . '; echo AB_NODE_STOPPED_PM2; '
        . 'fi; '
        . 'cd ' . $root . '; if [ -f .ab-node.pid ]; then kill $(cat .ab-node.pid) 2>/dev/null; rm -f .ab-node.pid; echo AB_NODE_STOPPED_PID; fi; '
        . 'echo AB_NODE_STOP_DONE';

    $res = ab_aapanel_exec($cmd);
    $runtime = $ctx['runtime'];
    $runtime['status'] = 'stopped';
    $runtime['last_stop_at'] = date('c');
    ab_node_save_runtime($serviceId, $customerId, $runtime);

    return ['ok' => true, 'message' => 'Stop requested', 'raw' => mb_substr(json_encode($res['data'] ?? $res), 0, 400)];
}

function ab_node_restart(int $serviceId, int $customerId): array
{
    ab_node_stop($serviceId, $customerId);
    return ab_node_start($serviceId, $customerId);
}

/**
 * Probe process status via pm2 / pid file.
 *
 * @return array{ok:bool,status:string,detail?:string,port?:int}
 */
function ab_node_status(int $serviceId, int $customerId): array
{
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return ['ok' => false, 'status' => 'unknown', 'error' => $ctx['error'] ?? ''];
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = ab_node_process_name($serviceId);
    $nameEsc = escapeshellarg($name);
    $port = (int) ($ctx['runtime']['port'] ?? ab_node_default_port($serviceId));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then '
        . 'pm2 jlist 2>/dev/null | head -c 8000; echo; '
        . 'pm2 describe ' . $nameEsc . ' 2>/dev/null | head -n 20; '
        . 'else echo NO_PM2; fi; '
        . 'cd ' . $root . '; '
        . 'if [ -f .ab-node.pid ]; then PID=$(cat .ab-node.pid); if kill -0 $PID 2>/dev/null; then echo AB_PID_ALIVE:$PID; else echo AB_PID_DEAD; fi; fi; '
        . 'ss -lntp 2>/dev/null | grep -E \':' . $port . '\\b\' | head -n 2 || netstat -lntp 2>/dev/null | grep -E \':' . $port . '\\b\' | head -n 2 || true; '
        . 'echo AB_STATUS_DONE';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $status = 'unknown';
    if (str_contains($raw, 'AB_PID_ALIVE') || str_contains($raw, 'online') || preg_match('/:' . $port . '\b/', $raw)) {
        $status = 'running';
    } elseif (str_contains($raw, 'AB_PID_DEAD') || str_contains($raw, 'stopped') || str_contains($raw, 'errored')) {
        $status = 'stopped';
    } elseif (($ctx['runtime']['status'] ?? '') === 'running') {
        $status = (string) $ctx['runtime']['status'];
    }

    // Update cached
    $runtime = $ctx['runtime'];
    $runtime['status'] = $status;
    $runtime['last_status_at'] = date('c');
    ab_node_save_runtime($serviceId, $customerId, $runtime);

    return [
        'ok' => true,
        'status' => $status,
        'port' => $port,
        'process' => $name,
        'detail' => mb_substr($raw, 0, 600),
    ];
}

/**
 * Tail app log (pm2 or .ab-node.log) — basic for T6/T10.
 */
function ab_node_logs(int $serviceId, int $customerId, int $lines = 80): array
{
    $ctx = ab_node_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = escapeshellarg(ab_node_process_name($serviceId));
    $n = max(20, min(200, $lines));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 logs ' . $name . ' --nostream --lines ' . $n . ' 2>&1 | tail -n ' . $n . '; '
        . 'else cd ' . $root . '; tail -n ' . $n . ' .ab-node.log 2>/dev/null || echo "(no log file yet — start the app first)"; fi';

    $res = ab_aapanel_exec($cmd);
    $raw = $res['data'] ?? $res;
    $text = is_string($raw) ? $raw : json_encode($raw, JSON_PRETTY_PRINT);
    // Try extract msg field
    if (is_array($raw)) {
        if (isset($raw['msg']) && is_string($raw['msg'])) {
            $text = $raw['msg'];
        } elseif (isset($raw['data']) && is_string($raw['data'])) {
            $text = $raw['data'];
        }
    }
    return ['ok' => true, 'log' => (string) $text];
}
