<?php
/**
 * ZIP + Git deploy into project root (T9).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/databases.php';

function ab_deploy_max_zip_bytes(): int
{
    return 50 * 1024 * 1024; // 50 MB
}

/**
 * @return list<array{at:string,type:string,ok:bool,detail:string,source?:string}>
 */
function ab_deploy_history(array $meta): array
{
    $h = $meta['deployments'] ?? [];
    return is_array($h) ? array_values($h) : [];
}

/**
 * @param array{type:string,ok:bool,detail:string,source?:string} $entry
 */
function ab_deploy_push_history(int $serviceId, int $customerId, array $entry): void
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return;
    }
    $meta = $loaded['meta'];
    $list = ab_deploy_history($meta);
    array_unshift($list, [
        'at' => date('c'),
        'type' => (string) ($entry['type'] ?? 'deploy'),
        'ok' => !empty($entry['ok']),
        'detail' => mb_substr((string) ($entry['detail'] ?? ''), 0, 400),
        'source' => (string) ($entry['source'] ?? ''),
    ]);
    $meta['deployments'] = array_slice($list, 0, 25);
    $meta['last_deploy'] = $meta['deployments'][0];
    ab_hosting_save_meta($serviceId, $customerId, $meta);
}

/**
 * Upload ZIP and extract into project root (or subfolder).
 *
 * @param array{subdir?:string,clear?:bool} $opts
 */
function ab_deploy_zip(int $serviceId, int $customerId, string $binary, string $filename, array $opts = []): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $filename = basename(str_replace('\\', '/', $filename));
    if ($filename === '' || !preg_match('/\.zip$/i', $filename)) {
        return ['ok' => false, 'error' => 'Upload a .zip file'];
    }
    if (strlen($binary) > ab_deploy_max_zip_bytes()) {
        return ['ok' => false, 'error' => 'ZIP too large (max 50MB)'];
    }
    if (strlen($binary) < 22) {
        return ['ok' => false, 'error' => 'Empty or invalid ZIP'];
    }

    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $root = (string) $base['root'];
    $subdir = trim(str_replace('\\', '/', (string) ($opts['subdir'] ?? '')), '/');
    if ($subdir !== '' && (str_contains($subdir, '..') || !preg_match('/^[a-zA-Z0-9_\-\/]+$/', $subdir))) {
        return ['ok' => false, 'error' => 'Invalid target subfolder'];
    }
    $dest = $subdir === '' ? $root : ab_files_normalize_path($root . '/' . $subdir);
    $jail = ab_files_resolve($root, $subdir === '' ? '' : $subdir);
    if (empty($jail['ok'])) {
        return ['ok' => false, 'error' => 'Invalid target path'];
    }

    // Ensure dest exists
    if ($subdir !== '') {
        ab_aapanel_request('/files?action=CreateDir', ['path' => $dest]);
    }

    $tmpName = 'ab-deploy-' . $serviceId . '-' . time() . '.zip';
    $tmpPath = rtrim($root, '/') . '/.ab-tmp-' . $tmpName;
    // Prefer /tmp on server
    $tmpServer = '/tmp/' . $tmpName;

    $up = ab_aapanel_upload_file('/tmp', $tmpName, $binary);
    if (empty($up['ok'])) {
        // fallback write into site then move
        $up2 = ab_files_upload($serviceId, $customerId, '', $tmpName, $binary);
        if (empty($up2['ok'])) {
            return ['ok' => false, 'error' => 'Could not upload ZIP: ' . ($up['error'] ?? $up2['error'] ?? '')];
        }
        $tmpServer = $root . '/' . $tmpName;
    }

    // Optional clear target (not root wipe of everything — only if subdir)
    if (!empty($opts['clear']) && $subdir !== '') {
        ab_aapanel_exec('rm -rf ' . escapeshellarg($dest . '/*'));
    }

    $uz = ab_aapanel_unzip($tmpServer, $dest);
    if (empty($uz['ok'])) {
        ab_aapanel_exec('cd ' . escapeshellarg($dest) . ' && unzip -qo ' . escapeshellarg($tmpServer));
    }

    // Flatten single top-level folder if zip has one directory
    ab_aapanel_exec(
        'cd ' . escapeshellarg($dest) . ' && '
        . 'if [ $(find . -mindepth 1 -maxdepth 1 | wc -l) -eq 1 ] && [ -d "$(find . -mindepth 1 -maxdepth 1 -type d | head -1)" ]; then '
        . 'd=$(find . -mindepth 1 -maxdepth 1 -type d | head -1); '
        . 'shopt -s dotglob 2>/dev/null; mv "$d"/* . 2>/dev/null; rmdir "$d" 2>/dev/null; fi; '
        . 'echo AB_DEPLOY_ZIP_OK'
    );

    // Cleanup zip
    ab_aapanel_request('/files?action=DeleteFile', ['path' => $tmpServer]);
    ab_aapanel_request('/files?action=DeleteFile', ['path' => $root . '/' . $tmpName]);

    $detail = 'ZIP ' . $filename . ' → ' . ($subdir === '' ? '/' : '/' . $subdir);
    ab_deploy_push_history($serviceId, $customerId, [
        'type' => 'zip',
        'ok' => true,
        'detail' => $detail,
        'source' => $filename,
    ]);

    // Remember for redeploy
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (!empty($loaded['ok'])) {
        $meta = $loaded['meta'];
        $meta['last_deploy_method'] = [
            'type' => 'zip',
            'filename' => $filename,
            'subdir' => $subdir,
            'at' => date('c'),
        ];
        ab_hosting_save_meta($serviceId, $customerId, $meta);
    }

    return ['ok' => true, 'message' => 'ZIP deployed: ' . $detail, 'path' => $dest];
}

/**
 * Git clone or pull into project root / subfolder.
 *
 * @param array{branch?:string,subdir?:string,force?:bool} $opts
 */
function ab_deploy_git(int $serviceId, int $customerId, string $repoUrl, array $opts = []): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $repoUrl = trim($repoUrl);
    // Allow https git urls and git@ carefully — only https/http for safety
    if (!preg_match('#^(https?://)[a-zA-Z0-9._\-/@:+%]+(\.git)?/?$#', $repoUrl) && !preg_match('#^https?://#', $repoUrl)) {
        return ['ok' => false, 'error' => 'Use an https:// Git URL (e.g. https://github.com/user/repo.git)'];
    }
    if (preg_match('/[;&|`$<>]/', $repoUrl) || str_contains($repoUrl, ' ')) {
        return ['ok' => false, 'error' => 'Invalid repository URL'];
    }

    $branch = trim((string) ($opts['branch'] ?? 'main'));
    $branch = preg_replace('/[^a-zA-Z0-9._\-\/]/', '', $branch) ?: 'main';
    $subdir = trim(str_replace('\\', '/', (string) ($opts['subdir'] ?? '')), '/');
    if ($subdir !== '' && (str_contains($subdir, '..') || !preg_match('/^[a-zA-Z0-9_\-\/]+$/', $subdir))) {
        return ['ok' => false, 'error' => 'Invalid target subfolder'];
    }

    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $root = (string) $base['root'];
    $dest = $subdir === '' ? $root : ab_files_normalize_path($root . '/' . $subdir);
    if ($subdir !== '') {
        ab_aapanel_request('/files?action=CreateDir', ['path' => $dest]);
    }

    $destEsc = escapeshellarg($dest);
    $urlEsc = escapeshellarg($repoUrl);
    $branchEsc = escapeshellarg($branch);
    $force = !empty($opts['force']);

    $cmd = 'export PATH="/usr/local/bin:/usr/bin:$PATH"; '
        . 'if ! command -v git >/dev/null 2>&1; then echo AB_GIT_MISSING; exit 1; fi; '
        . 'cd ' . $destEsc . '; '
        . 'if [ -d .git ]; then '
        . 'git fetch --all --prune 2>&1; '
        . 'git checkout ' . $branchEsc . ' 2>&1; '
        . 'git pull --ff-only origin ' . $branchEsc . ' 2>&1; '
        . 'echo AB_GIT_PULL_OK; '
        . 'else '
        . ($force
            ? 'rm -rf ./* ./.[!.]* 2>/dev/null; '
            : '')
        . 'git clone --depth 1 -b ' . $branchEsc . ' ' . $urlEsc . ' . 2>&1 '
        . '|| git clone --depth 1 ' . $urlEsc . ' . 2>&1; '
        . 'echo AB_GIT_CLONE_OK; '
        . 'fi';

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);

    if (str_contains($raw, 'AB_GIT_MISSING')) {
        return ['ok' => false, 'error' => 'Git is not installed on the server'];
    }

    $ok = str_contains($raw, 'AB_GIT_PULL_OK') || str_contains($raw, 'AB_GIT_CLONE_OK')
        || str_contains(strtolower($raw), 'already up to date')
        || str_contains(strtolower($raw), 'fast-forward');

    $detail = ($ok ? 'Git OK' : 'Git may have failed') . ' ' . $repoUrl . ' @ ' . $branch;
    ab_deploy_push_history($serviceId, $customerId, [
        'type' => 'git',
        'ok' => $ok,
        'detail' => $detail,
        'source' => $repoUrl,
    ]);

    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (!empty($loaded['ok'])) {
        $meta = $loaded['meta'];
        $meta['last_deploy_method'] = [
            'type' => 'git',
            'url' => $repoUrl,
            'branch' => $branch,
            'subdir' => $subdir,
            'at' => date('c'),
        ];
        $meta['git'] = [
            'url' => $repoUrl,
            'branch' => $branch,
            'subdir' => $subdir,
        ];
        ab_hosting_save_meta($serviceId, $customerId, $meta);
    }

    if (!$ok && empty($res['ok'])) {
        return ['ok' => false, 'error' => 'Git deploy failed', 'raw' => mb_substr($raw, 0, 600)];
    }

    return [
        'ok' => true,
        'message' => $detail,
        'detail' => mb_substr($raw, 0, 500),
        'strict_ok' => $ok,
    ];
}

/**
 * Re-run last git deploy (ZIP cannot re-upload).
 */
function ab_deploy_redeploy_last(int $serviceId, int $customerId): array
{
    $loaded = ab_hosting_load_service($serviceId, $customerId);
    if (empty($loaded['ok'])) {
        return $loaded;
    }
    $last = $loaded['meta']['last_deploy_method'] ?? null;
    if (!is_array($last) || ($last['type'] ?? '') !== 'git') {
        return ['ok' => false, 'error' => 'No previous Git deploy to re-run. Upload ZIP again or set a Git URL.'];
    }
    return ab_deploy_git($serviceId, $customerId, (string) ($last['url'] ?? ''), [
        'branch' => (string) ($last['branch'] ?? 'main'),
        'subdir' => (string) ($last['subdir'] ?? ''),
    ]);
}
