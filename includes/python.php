<?php
/**
 * Python app stack — venv, requirements, env, PM2/nohup process control (T7).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/databases.php';
require_once __DIR__ . '/nodejs.php'; // shared env parse + dotenv helpers

function ab_python_process_name(int $serviceId): string
{
    return 'ab-py-s' . $serviceId;
}

function ab_python_default_port(int $serviceId): int
{
    return ab_node_default_port($serviceId);
}

/**
 * @return array{ok:bool,root?:string,project?:array,runtime?:array,meta?:array,error?:string}
 */
function ab_python_context(int $serviceId, int $customerId): array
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
        $runtime['port'] = ab_python_default_port($serviceId);
    }
    if (empty($runtime['start_command'])) {
        $runtime['start_command'] = 'python app.py';
    }
    if (empty($runtime['build_command'])) {
        $runtime['build_command'] = 'pip install -r requirements.txt';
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
function ab_python_save_runtime(int $serviceId, int $customerId, array $runtime): bool
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return false;
    }
    $meta = $loaded['meta'];
    $meta['runtime'] = $runtime;
    $meta['stack'] = $meta['stack'] ?? 'python';
    return ab_hosting_save_meta($serviceId, $customerId, $meta);
}

function ab_python_sync_dotenv(int $serviceId, int $customerId): array
{
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $env = is_array($runtime['env'] ?? null) ? $runtime['env'] : [];
    $env['PORT'] = (string) (int) ($runtime['port'] ?? ab_python_default_port($serviceId));
    $env['PYTHONUNBUFFERED'] = (string) ($env['PYTHONUNBUFFERED'] ?? '1');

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

/** @param mixed $envInput */
function ab_python_save_env(int $serviceId, int $customerId, $envInput): array
{
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $runtime = $ctx['runtime'];
    $runtime['env'] = ab_node_parse_env($envInput);
    if (!ab_python_save_runtime($serviceId, $customerId, $runtime)) {
        return ['ok' => false, 'error' => 'Could not save env'];
    }
    $sync = ab_python_sync_dotenv($serviceId, $customerId);
    if (empty($sync['ok'])) {
        return $sync;
    }
    return ['ok' => true, 'env' => $runtime['env'], 'message' => 'Environment saved and .env synced'];
}

function ab_python_save_settings(int $serviceId, int $customerId, array $opts): array
{
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $runtime = $ctx['runtime'];
    if (isset($opts['start_command'])) {
        $cmd = trim((string) $opts['start_command']);
        if ($cmd !== '' && !preg_match('/[;&|`$<>]/', $cmd)) {
            $runtime['start_command'] = mb_substr($cmd, 0, 160);
        }
    }
    if (isset($opts['build_command'])) {
        $cmd = trim((string) $opts['build_command']);
        if ($cmd !== '' && !preg_match('/[;&|`$<>]/', $cmd)) {
            $runtime['build_command'] = mb_substr($cmd, 0, 160);
        }
    }
    if (isset($opts['port'])) {
        $port = (int) $opts['port'];
        if ($port >= 1024 && $port <= 65535) {
            $runtime['port'] = $port;
        }
    }
    if (!ab_python_save_runtime($serviceId, $customerId, $runtime)) {
        return ['ok' => false, 'error' => 'Could not save settings'];
    }
    ab_python_sync_dotenv($serviceId, $customerId);
    return ['ok' => true, 'runtime' => $runtime];
}

/**
 * Scaffold app.py + requirements.txt (+ venv path note).
 */
function ab_python_scaffold(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $port = (int) ($runtime['port'] ?? ab_python_default_port($serviceId));

    $reqPath = $root . '/requirements.txt';
    $reqCheck = ab_aapanel_request('/files?action=GetFileBody', ['path' => $reqPath]);
    $hasReq = !empty($reqCheck['ok']) && !empty($reqCheck['data']);
    if (!$hasReq) {
        $req = "# Armorbullet Python project\n"
            . "# Uncomment for production servers:\n"
            . "# gunicorn>=21.0.0\n"
            . "# flask>=3.0.0\n"
            . "# fastapi>=0.110.0\n"
            . "# uvicorn[standard]>=0.27.0\n";
        ab_aapanel_request('/files?action=CreateFile', ['path' => $reqPath]);
        ab_aapanel_request('/files?action=SaveFileBody', [
            'path' => $reqPath,
            'data' => $req,
            'encoding' => 'utf-8',
        ], ['timeout' => 60]);
    }

    $appPath = $root . '/app.py';
    $appCheck = ab_aapanel_request('/files?action=GetFileBody', ['path' => $appPath]);
    $hasApp = !empty($appCheck['ok']) && !empty($appCheck['data']);
    if (!$hasApp) {
        $appPy = <<<'PY'
#!/usr/bin/env python3
"""Armorbullet starter — replace with Flask/FastAPI/Django as needed."""
import os
from http.server import BaseHTTPRequestHandler, HTTPServer

PORT = int(os.environ.get("PORT", "3000"))


class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        body = (
            "<!doctype html><html><head><title>Python app</title></head>"
            "<body style='font-family:system-ui;padding:2rem'>"
            "<h1>Python is running</h1>"
            f"<p>Port <code>{PORT}</code> · Armorbullet Host</p>"
            "<p>Replace <code>app.py</code> or set start command (gunicorn/uvicorn) in the project panel.</p>"
            "</body></html>"
        ).encode("utf-8")
        self.send_response(200)
        self.send_header("Content-Type", "text/html; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, fmt, *args):
        print("[%s] %s" % (self.log_date_time_string(), fmt % args))


if __name__ == "__main__":
    server = HTTPServer(("0.0.0.0", PORT), Handler)
    print("Listening on %s" % PORT, flush=True)
    server.serve_forever()
PY;
        ab_aapanel_request('/files?action=CreateFile', ['path' => $appPath]);
        ab_aapanel_request('/files?action=SaveFileBody', [
            'path' => $appPath,
            'data' => $appPy,
            'encoding' => 'utf-8',
        ], ['timeout' => 60]);
    }

    // wsgi module alias for gunicorn users: app:app won't work with stdlib server —
    // document python app.py as default. Optional wsgi.py for gunicorn later.

    ab_python_sync_dotenv($serviceId, $customerId);

    $runtime['scaffolded_at'] = date('c');
    $runtime['port'] = $port;
    if (empty($runtime['start_command']) || $runtime['start_command'] === 'gunicorn app:app') {
        // Prefer stdlib starter so scaffold works without pip packages
        $runtime['start_command'] = 'python app.py';
    }
    ab_python_save_runtime($serviceId, $customerId, $runtime);

    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (!empty($loaded['ok'])) {
        $meta = $loaded['meta'];
        $meta['stack'] = 'python';
        $meta['stack_set_at'] = $meta['stack_set_at'] ?? date('c');
        $meta['runtime'] = $runtime;
        ab_hosting_save_meta($serviceId, $customerId, $meta);
    }

    // Create venv in background-friendly shell
    $rootEsc = escapeshellarg($root);
    ab_aapanel_exec(
        'cd ' . $rootEsc . ' && '
        . '(command -v python3 >/dev/null && python3 -m venv .venv || python -m venv .venv) 2>&1; '
        . 'echo AB_PY_VENV_DONE'
    );

    return [
        'ok' => true,
        'message' => $hasApp
            ? 'Env synced. app.py already present. venv ensured.'
            : 'Created app.py + requirements.txt and virtualenv.',
        'port' => $port,
        'had_app' => $hasApp,
    ];
}

/**
 * Create/update venv and pip install -r requirements.txt
 */
function ab_python_build(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $build = (string) ($ctx['runtime']['build_command'] ?? 'pip install -r requirements.txt');
    if ($build === '' || preg_match('/[;&|`$<>]/', $build)) {
        $build = 'pip install -r requirements.txt';
    }
    ab_python_sync_dotenv($serviceId, $customerId);

    // Prefer venv pip
    $cmd = 'cd ' . $root . ' && '
        . 'export PATH="/usr/local/bin:/usr/bin:$PATH"; '
        . 'if [ ! -d .venv ]; then (python3 -m venv .venv || python -m venv .venv); fi; '
        . 'if [ -x .venv/bin/pip ]; then '
        . '.venv/bin/pip install --upgrade pip -q; '
        . '.venv/bin/' . $build . ' 2>&1; '
        . 'elif [ -x .venv/Scripts/pip ]; then '
        . '.venv/Scripts/pip install --upgrade pip -q; '
        . '.venv/Scripts/' . $build . ' 2>&1; '
        . 'else '
        . 'python3 -m pip install -r requirements.txt 2>&1 || pip install -r requirements.txt 2>&1; '
        . 'fi; '
        . 'echo AB_PY_BUILD_EXIT:$?';

    // If custom build already includes pip path, run as-is inside root with venv activate
    if (str_starts_with($build, 'pip ') || str_starts_with($build, 'python')) {
        // already handled
    }

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $ok = !empty($res['ok']) && (
        str_contains($raw, 'AB_PY_BUILD_EXIT:0')
        || str_contains(strtolower($raw), 'successfully installed')
        || str_contains(strtolower($raw), 'requirement already satisfied')
    );

    $runtime = $ctx['runtime'];
    $runtime['last_build_at'] = date('c');
    $runtime['last_build_ok'] = $ok;
    ab_python_save_runtime($serviceId, $customerId, $runtime);

    return [
        'ok' => true,
        'message' => 'Build finished (venv + ' . $build . ')',
        'detail' => mb_substr($raw, 0, 800),
        'strict_ok' => $ok,
    ];
}

/**
 * Resolve python binary inside project (venv preferred).
 */
function ab_python_bin_prefix(string $rootEscaped): string
{
    // shell snippet assuming already cd'd or using full paths — used in composed commands
    return 'if [ -x .venv/bin/python ]; then PY=.venv/bin/python; '
        . 'elif [ -x .venv/Scripts/python.exe ]; then PY=.venv/Scripts/python.exe; '
        . 'elif command -v python3 >/dev/null; then PY=python3; '
        . 'else PY=python; fi; ';
}

function ab_python_start(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $port = (int) ($runtime['port'] ?? ab_python_default_port($serviceId));
    $start = (string) ($runtime['start_command'] ?? 'python app.py');
    if ($start === '' || preg_match('/[;&|`$<>]/', $start)) {
        $start = 'python app.py';
    }
    // Map bare "python ..." to venv python when possible
    if (preg_match('/^python3?\s+/', $start)) {
        $start = preg_replace('/^python3?\s+/', '', $start, 1) ?? $start;
        $startInner = 'if [ -x .venv/bin/python ]; then .venv/bin/python ' . $start
            . '; elif [ -x .venv/Scripts/python.exe ]; then .venv/Scripts/python.exe ' . $start
            . '; else python3 ' . $start . ' || python ' . $start . '; fi';
    } elseif (str_starts_with($start, 'gunicorn') || str_starts_with($start, 'uvicorn')) {
        $startInner = 'if [ -x .venv/bin/' . strtok($start, ' ') . ' ]; then .venv/bin/' . $start
            . '; elif command -v ' . strtok($start, ' ') . ' >/dev/null; then ' . $start
            . '; else ' . $start . '; fi';
        // strtok consumes - rebuild carefully
        $bin = explode(' ', $start, 2)[0];
        $rest = $start;
        $startInner = 'if [ -x .venv/bin/' . $bin . ' ]; then .venv/bin/' . $rest
            . '; else ' . $rest . '; fi';
    } else {
        $startInner = $start;
    }

    $name = ab_python_process_name($serviceId);
    ab_python_sync_dotenv($serviceId, $customerId);

    $rootEsc = escapeshellarg($root);
    $nameEsc = escapeshellarg($name);

    $inner = 'set -a; [ -f .env ] && . ./.env; set +a; export PORT=' . $port . '; export PYTHONUNBUFFERED=1; '
        . $startInner;

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'cd ' . $rootEsc . '; '
        . 'if command -v pm2 >/dev/null 2>&1; then '
        . 'pm2 delete ' . $nameEsc . ' >/dev/null 2>&1; '
        . 'pm2 start bash --name ' . $nameEsc . ' --cwd ' . $rootEsc . ' -- -c ' . escapeshellarg($inner) . '; '
        . 'pm2 save >/dev/null 2>&1; '
        . 'echo AB_PY_STARTED_PM2; '
        . 'else '
        . 'if [ -f .ab-python.pid ]; then kill $(cat .ab-python.pid) 2>/dev/null; fi; '
        . 'nohup bash -c ' . escapeshellarg($inner) . ' > .ab-python.log 2>&1 & echo $! > .ab-python.pid; '
        . 'echo AB_PY_STARTED_NOHUP; '
        . 'fi';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $started = str_contains($raw, 'AB_PY_STARTED_PM2') || str_contains($raw, 'AB_PY_STARTED_NOHUP') || !empty($res['ok']);

    $runtime['process_name'] = $name;
    $runtime['last_start_at'] = date('c');
    $runtime['status'] = $started ? 'running' : 'unknown';
    $runtime['port'] = $port;
    ab_python_save_runtime($serviceId, $customerId, $runtime);

    if (!$started) {
        return ['ok' => false, 'error' => 'Start may have failed', 'raw' => mb_substr($raw, 0, 500)];
    }
    return [
        'ok' => true,
        'message' => 'Python app start requested on port ' . $port,
        'port' => $port,
        'process' => $name,
    ];
}

function ab_python_stop(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = escapeshellarg(ab_python_process_name($serviceId));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 stop ' . $name . '; pm2 delete ' . $name . '; echo AB_PY_STOPPED_PM2; fi; '
        . 'cd ' . $root . '; if [ -f .ab-python.pid ]; then kill $(cat .ab-python.pid) 2>/dev/null; rm -f .ab-python.pid; echo AB_PY_STOPPED_PID; fi; '
        . 'echo AB_PY_STOP_DONE';

    $res = ab_aapanel_exec($cmd);
    $runtime = $ctx['runtime'];
    $runtime['status'] = 'stopped';
    $runtime['last_stop_at'] = date('c');
    ab_python_save_runtime($serviceId, $customerId, $runtime);

    return ['ok' => true, 'message' => 'Stop requested', 'raw' => mb_substr(json_encode($res['data'] ?? $res), 0, 400)];
}

function ab_python_restart(int $serviceId, int $customerId): array
{
    ab_python_stop($serviceId, $customerId);
    return ab_python_start($serviceId, $customerId);
}

/**
 * @return array{ok:bool,status:string,detail?:string,port?:int,process?:string}
 */
function ab_python_status(int $serviceId, int $customerId): array
{
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return ['ok' => false, 'status' => 'unknown', 'error' => $ctx['error'] ?? ''];
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = ab_python_process_name($serviceId);
    $nameEsc = escapeshellarg($name);
    $port = (int) ($ctx['runtime']['port'] ?? ab_python_default_port($serviceId));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 describe ' . $nameEsc . ' 2>/dev/null | head -n 20; fi; '
        . 'cd ' . $root . '; '
        . 'if [ -f .ab-python.pid ]; then PID=$(cat .ab-python.pid); if kill -0 $PID 2>/dev/null; then echo AB_PID_ALIVE:$PID; else echo AB_PID_DEAD; fi; fi; '
        . 'ss -lntp 2>/dev/null | grep -E \':' . $port . '\\b\' | head -n 2 || netstat -lntp 2>/dev/null | grep -E \':' . $port . '\\b\' | head -n 2 || true; '
        . 'echo AB_STATUS_DONE';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $status = 'unknown';
    if (str_contains($raw, 'AB_PID_ALIVE') || str_contains($raw, 'online') || preg_match('/:' . $port . '\b/', $raw)) {
        $status = 'running';
    } elseif (str_contains($raw, 'AB_PID_DEAD') || str_contains($raw, 'stopped')) {
        $status = 'stopped';
    } elseif (($ctx['runtime']['status'] ?? '') !== '') {
        $status = (string) $ctx['runtime']['status'];
    }

    $runtime = $ctx['runtime'];
    $runtime['status'] = $status;
    $runtime['last_status_at'] = date('c');
    ab_python_save_runtime($serviceId, $customerId, $runtime);

    return [
        'ok' => true,
        'status' => $status,
        'port' => $port,
        'process' => $name,
        'detail' => mb_substr($raw, 0, 600),
        'message' => 'Status: ' . $status,
    ];
}

function ab_python_logs(int $serviceId, int $customerId, int $lines = 80): array
{
    $ctx = ab_python_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = escapeshellarg(ab_python_process_name($serviceId));
    $n = max(20, min(200, $lines));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 logs ' . $name . ' --nostream --lines ' . $n . ' 2>&1 | tail -n ' . $n . '; '
        . 'else cd ' . $root . '; tail -n ' . $n . ' .ab-python.log 2>/dev/null || echo "(no log file yet — start the app first)"; fi';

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
    return ['ok' => true, 'log' => (string) $text];
}
