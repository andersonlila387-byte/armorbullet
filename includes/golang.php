<?php
/**
 * Go app stack — scaffold, go build, env, PM2/nohup process control (T8).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/databases.php';
require_once __DIR__ . '/nodejs.php'; // shared env parse + dotenv helpers

function ab_go_process_name(int $serviceId): string
{
    return 'ab-go-s' . $serviceId;
}

function ab_go_default_port(int $serviceId): int
{
    return ab_node_default_port($serviceId);
}

/**
 * @return array{ok:bool,root?:string,project?:array,runtime?:array,meta?:array,error?:string}
 */
function ab_go_context(int $serviceId, int $customerId): array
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
        $runtime['port'] = ab_go_default_port($serviceId);
    }
    if (empty($runtime['start_command'])) {
        $runtime['start_command'] = './app';
    }
    if (empty($runtime['build_command'])) {
        $runtime['build_command'] = 'go build -o app .';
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
function ab_go_save_runtime(int $serviceId, int $customerId, array $runtime): bool
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return false;
    }
    $meta = $loaded['meta'];
    $meta['runtime'] = $runtime;
    $meta['stack'] = $meta['stack'] ?? 'golang';
    return ab_hosting_save_meta($serviceId, $customerId, $meta);
}

function ab_go_sync_dotenv(int $serviceId, int $customerId): array
{
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $env = is_array($runtime['env'] ?? null) ? $runtime['env'] : [];
    $env['PORT'] = (string) (int) ($runtime['port'] ?? ab_go_default_port($serviceId));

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
function ab_go_save_env(int $serviceId, int $customerId, $envInput): array
{
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $runtime = $ctx['runtime'];
    $runtime['env'] = ab_node_parse_env($envInput);
    if (!ab_go_save_runtime($serviceId, $customerId, $runtime)) {
        return ['ok' => false, 'error' => 'Could not save env'];
    }
    $sync = ab_go_sync_dotenv($serviceId, $customerId);
    if (empty($sync['ok'])) {
        return $sync;
    }
    return ['ok' => true, 'env' => $runtime['env'], 'message' => 'Environment saved and .env synced'];
}

function ab_go_save_settings(int $serviceId, int $customerId, array $opts): array
{
    $ctx = ab_go_context($serviceId, $customerId);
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
    if (!ab_go_save_runtime($serviceId, $customerId, $runtime)) {
        return ['ok' => false, 'error' => 'Could not save settings'];
    }
    ab_go_sync_dotenv($serviceId, $customerId);
    return ['ok' => true, 'runtime' => $runtime];
}

/**
 * Scaffold main.go + go.mod if missing.
 */
function ab_go_scaffold(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $port = (int) ($runtime['port'] ?? ab_go_default_port($serviceId));
    $modName = 'ab-s' . $serviceId;
    $display = preg_replace('/[^a-z0-9\-]/', '-', strtolower((string) ($ctx['project']['display_name'] ?? $modName))) ?: $modName;
    $display = trim($display, '-') ?: $modName;

    $mainPath = $root . '/main.go';
    $mainCheck = ab_aapanel_request('/files?action=GetFileBody', ['path' => $mainPath]);
    $hasMain = !empty($mainCheck['ok']) && !empty($mainCheck['data']);
    if (!$hasMain) {
        $mainGo = <<<'GO'
package main

import (
	"fmt"
	"log"
	"net/http"
	"os"
)

func main() {
	port := os.Getenv("PORT")
	if port == "" {
		port = "3000"
	}
	mux := http.NewServeMux()
	mux.HandleFunc("/", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "text/html; charset=utf-8")
		fmt.Fprintf(w, `<!doctype html><html><head><title>Go app</title></head>
<body style="font-family:system-ui;padding:2rem">
<h1>Go is running</h1>
<p>Port <code>%s</code> · Armorbullet Host</p>
<p>Replace <code>main.go</code> or upload a binary named <code>app</code>.</p>
</body></html>`, port)
	})
	addr := "0.0.0.0:" + port
	log.Println("Listening on", addr)
	if err := http.ListenAndServe(addr, mux); err != nil {
		log.Fatal(err)
	}
}
GO;
        ab_aapanel_request('/files?action=CreateFile', ['path' => $mainPath]);
        ab_aapanel_request('/files?action=SaveFileBody', [
            'path' => $mainPath,
            'data' => $mainGo,
            'encoding' => 'utf-8',
        ], ['timeout' => 60]);
    }

    $modPath = $root . '/go.mod';
    $modCheck = ab_aapanel_request('/files?action=GetFileBody', ['path' => $modPath]);
    $hasMod = !empty($modCheck['ok']) && !empty($modCheck['data']);
    if (!$hasMod) {
        $mod = "module " . $display . "\n\ngo 1.21\n";
        ab_aapanel_request('/files?action=CreateFile', ['path' => $modPath]);
        ab_aapanel_request('/files?action=SaveFileBody', [
            'path' => $modPath,
            'data' => $mod,
            'encoding' => 'utf-8',
        ], ['timeout' => 60]);
    }

    ab_go_sync_dotenv($serviceId, $customerId);

    $runtime['scaffolded_at'] = date('c');
    $runtime['port'] = $port;
    if (empty($runtime['start_command'])) {
        $runtime['start_command'] = './app';
    }
    if (empty($runtime['build_command'])) {
        $runtime['build_command'] = 'go build -o app .';
    }
    ab_go_save_runtime($serviceId, $customerId, $runtime);

    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (!empty($loaded['ok'])) {
        $meta = $loaded['meta'];
        $meta['stack'] = 'golang';
        $meta['stack_set_at'] = $meta['stack_set_at'] ?? date('c');
        $meta['runtime'] = $runtime;
        ab_hosting_save_meta($serviceId, $customerId, $meta);
    }

    return [
        'ok' => true,
        'message' => $hasMain
            ? 'Env synced. main.go already present.'
            : 'Created main.go + go.mod scaffold. Run build to compile ./app.',
        'port' => $port,
        'had_main' => $hasMain,
    ];
}

/**
 * Run go build (or custom build command).
 */
function ab_go_build(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $build = (string) ($ctx['runtime']['build_command'] ?? 'go build -o app .');
    if ($build === '' || preg_match('/[;&|`$<>]/', $build)) {
        $build = 'go build -o app .';
    }
    ab_go_sync_dotenv($serviceId, $customerId);

    $cmd = 'cd ' . $root . ' && '
        . 'export PATH="/usr/local/go/bin:/usr/local/bin:/usr/bin:$HOME/go/bin:$PATH"; '
        . 'export GOPATH="${GOPATH:-$HOME/go}"; '
        . 'export GO111MODULE=on; '
        . 'if ! command -v go >/dev/null 2>&1; then echo AB_GO_MISSING; exit 1; fi; '
        . $build . ' 2>&1; '
        . 'chmod +x ./app 2>/dev/null; '
        . 'echo AB_GO_BUILD_EXIT:$?';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $ok = !empty($res['ok']) && (
        str_contains($raw, 'AB_GO_BUILD_EXIT:0')
        || (!str_contains($raw, 'AB_GO_MISSING') && !str_contains(strtolower($raw), 'error:'))
    );
    if (str_contains($raw, 'AB_GO_MISSING')) {
        $runtime = $ctx['runtime'];
        $runtime['last_build_at'] = date('c');
        $runtime['last_build_ok'] = false;
        ab_go_save_runtime($serviceId, $customerId, $runtime);
        return [
            'ok' => false,
            'error' => 'Go toolchain not found on server. Install Go, or upload a prebuilt binary named "app".',
            'detail' => mb_substr($raw, 0, 500),
        ];
    }

    $runtime = $ctx['runtime'];
    $runtime['last_build_at'] = date('c');
    $runtime['last_build_ok'] = $ok;
    ab_go_save_runtime($serviceId, $customerId, $runtime);

    return [
        'ok' => true,
        'message' => 'Build finished: ' . $build,
        'detail' => mb_substr($raw, 0, 800),
        'strict_ok' => $ok,
    ];
}

function ab_go_start(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = (string) $ctx['root'];
    $runtime = $ctx['runtime'];
    $port = (int) ($runtime['port'] ?? ab_go_default_port($serviceId));
    $start = (string) ($runtime['start_command'] ?? './app');
    if ($start === '' || preg_match('/[;&|`$<>]/', $start)) {
        $start = './app';
    }
    // Prefer ./app if present
    $startInner = $start;
    if ($start === './app' || $start === 'app') {
        $startInner = 'if [ -x ./app ]; then ./app; elif [ -f ./app ]; then chmod +x ./app && ./app; else echo "Binary ./app missing — run Build first"; exit 1; fi';
    }

    $name = ab_go_process_name($serviceId);
    ab_go_sync_dotenv($serviceId, $customerId);

    $rootEsc = escapeshellarg($root);
    $nameEsc = escapeshellarg($name);
    $inner = 'set -a; [ -f .env ] && . ./.env; set +a; export PORT=' . $port . '; ' . $startInner;

    $cmd = 'export PATH="/usr/local/go/bin:/usr/local/bin:/usr/bin:$HOME/go/bin:$HOME/.local/bin:$PATH"; '
        . 'cd ' . $rootEsc . '; '
        . 'if command -v pm2 >/dev/null 2>&1; then '
        . 'pm2 delete ' . $nameEsc . ' >/dev/null 2>&1; '
        . 'pm2 start bash --name ' . $nameEsc . ' --cwd ' . $rootEsc . ' -- -c ' . escapeshellarg($inner) . '; '
        . 'pm2 save >/dev/null 2>&1; '
        . 'echo AB_GO_STARTED_PM2; '
        . 'else '
        . 'if [ -f .ab-go.pid ]; then kill $(cat .ab-go.pid) 2>/dev/null; fi; '
        . 'nohup bash -c ' . escapeshellarg($inner) . ' > .ab-go.log 2>&1 & echo $! > .ab-go.pid; '
        . 'echo AB_GO_STARTED_NOHUP; '
        . 'fi';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    $started = str_contains($raw, 'AB_GO_STARTED_PM2') || str_contains($raw, 'AB_GO_STARTED_NOHUP') || !empty($res['ok']);

    $runtime['process_name'] = $name;
    $runtime['last_start_at'] = date('c');
    $runtime['status'] = $started ? 'running' : 'unknown';
    $runtime['port'] = $port;
    ab_go_save_runtime($serviceId, $customerId, $runtime);

    if (!$started) {
        return ['ok' => false, 'error' => 'Start may have failed', 'raw' => mb_substr($raw, 0, 500)];
    }
    return [
        'ok' => true,
        'message' => 'Go app start requested on port ' . $port,
        'port' => $port,
        'process' => $name,
    ];
}

function ab_go_stop(int $serviceId, int $customerId): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = escapeshellarg(ab_go_process_name($serviceId));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 stop ' . $name . '; pm2 delete ' . $name . '; echo AB_GO_STOPPED_PM2; fi; '
        . 'cd ' . $root . '; if [ -f .ab-go.pid ]; then kill $(cat .ab-go.pid) 2>/dev/null; rm -f .ab-go.pid; echo AB_GO_STOPPED_PID; fi; '
        . 'echo AB_GO_STOP_DONE';

    $res = ab_aapanel_exec($cmd);
    $runtime = $ctx['runtime'];
    $runtime['status'] = 'stopped';
    $runtime['last_stop_at'] = date('c');
    ab_go_save_runtime($serviceId, $customerId, $runtime);

    return ['ok' => true, 'message' => 'Stop requested', 'raw' => mb_substr(json_encode($res['data'] ?? $res), 0, 400)];
}

function ab_go_restart(int $serviceId, int $customerId): array
{
    ab_go_stop($serviceId, $customerId);
    return ab_go_start($serviceId, $customerId);
}

/**
 * @return array{ok:bool,status:string,detail?:string,port?:int,process?:string,message?:string}
 */
function ab_go_status(int $serviceId, int $customerId): array
{
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return ['ok' => false, 'status' => 'unknown', 'error' => $ctx['error'] ?? ''];
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = ab_go_process_name($serviceId);
    $nameEsc = escapeshellarg($name);
    $port = (int) ($ctx['runtime']['port'] ?? ab_go_default_port($serviceId));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 describe ' . $nameEsc . ' 2>/dev/null | head -n 20; fi; '
        . 'cd ' . $root . '; '
        . 'if [ -f .ab-go.pid ]; then PID=$(cat .ab-go.pid); if kill -0 $PID 2>/dev/null; then echo AB_PID_ALIVE:$PID; else echo AB_PID_DEAD; fi; fi; '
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
    ab_go_save_runtime($serviceId, $customerId, $runtime);

    return [
        'ok' => true,
        'status' => $status,
        'port' => $port,
        'process' => $name,
        'detail' => mb_substr($raw, 0, 600),
        'message' => 'Status: ' . $status,
    ];
}

function ab_go_logs(int $serviceId, int $customerId, int $lines = 80): array
{
    $ctx = ab_go_context($serviceId, $customerId);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    $root = escapeshellarg((string) $ctx['root']);
    $name = escapeshellarg(ab_go_process_name($serviceId));
    $n = max(20, min(200, $lines));

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$HOME/.local/bin:$PATH"; '
        . 'if command -v pm2 >/dev/null 2>&1; then pm2 logs ' . $name . ' --nostream --lines ' . $n . ' 2>&1 | tail -n ' . $n . '; '
        . 'else cd ' . $root . '; tail -n ' . $n . ' .ab-go.log 2>/dev/null || echo "(no log file yet — start the app first)"; fi';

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
