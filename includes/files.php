<?php
/**
 * Customer file manager — aaPanel-backed, path-jailed to project root.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/projects.php';

/** Max edit size (bytes) for in-browser editor */
function ab_files_max_edit_bytes(): int
{
    return 512 * 1024; // 512 KB
}

function ab_files_max_upload_bytes(): int
{
    return 20 * 1024 * 1024; // 20 MB
}

/**
 * Resolve allowed root path for a customer's hosting service.
 * @return array{ok:bool,root?:string,project?:array,error?:string}
 */
function ab_files_service_root(int $serviceId, int $customerId): array
{
    $project = ab_project_get($serviceId, $customerId);
    if (!$project) {
        return ['ok' => false, 'error' => 'Project not found'];
    }
    $cfg = ab_aapanel_config();
    $meta = $project['meta'] ?? [];
    $root = (string) ($meta['path'] ?? $project['path'] ?? '');
    if ($root === '' || $root === '/') {
        $domain = (string) ($project['domain'] ?? $meta['domain'] ?? $meta['site_name'] ?? '');
        if ($domain !== '') {
            $root = $cfg['sites_root'] . '/' . $domain;
        } else {
            $root = $cfg['sites_root'] . '/c' . $customerId . '-s' . $serviceId . '.' . $cfg['default_domain_suffix'];
        }
    }
    $root = ab_files_normalize_path($root);
    // Must stay under sites_root
    $sitesRoot = ab_files_normalize_path($cfg['sites_root']);
    if ($root !== $sitesRoot && !str_starts_with($root . '/', $sitesRoot . '/')) {
        return ['ok' => false, 'error' => 'Invalid site path'];
    }
    return ['ok' => true, 'root' => $root, 'project' => $project];
}

function ab_files_normalize_path(string $path): string
{
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('#/+#', '/', $path) ?? $path;
    // Resolve . and ..
    $parts = [];
    foreach (explode('/', $path) as $seg) {
        if ($seg === '' || $seg === '.') {
            continue;
        }
        if ($seg === '..') {
            array_pop($parts);
            continue;
        }
        $parts[] = $seg;
    }
    $out = '/' . implode('/', $parts);
    return $out === '/' ? '/' : rtrim($out, '/');
}

/**
 * Join root + relative path and ensure jail.
 * @return array{ok:bool,path?:string,error?:string}
 */
function ab_files_resolve(string $root, string $relative): array
{
    $root = ab_files_normalize_path($root);
    $relative = str_replace('\\', '/', $relative);
    $relative = ltrim($relative, '/');
    if (str_contains($relative, "\0")) {
        return ['ok' => false, 'error' => 'Invalid path'];
    }
    $full = $relative === '' ? $root : ab_files_normalize_path($root . '/' . $relative);
    if ($full !== $root && !str_starts_with($full . '/', $root . '/')) {
        return ['ok' => false, 'error' => 'Path outside project'];
    }
    return ['ok' => true, 'path' => $full];
}

function ab_files_relative_to_root(string $root, string $full): string
{
    $root = ab_files_normalize_path($root);
    $full = ab_files_normalize_path($full);
    if ($full === $root) {
        return '';
    }
    if (str_starts_with($full, $root . '/')) {
        return substr($full, strlen($root) + 1);
    }
    return '';
}

/**
 * List directory via aaPanel.
 * @return array{ok:bool,error?:string,path?:string,relative?:string,entries?:list<array>}
 */
function ab_files_list(int $serviceId, int $customerId, string $relative = ''): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'File server not configured (aaPanel API)'];
    }
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $root = (string) $base['root'];
    $res = ab_files_resolve($root, $relative);
    if (empty($res['ok'])) {
        return $res;
    }
    $path = (string) $res['path'];

    $api = ab_aapanel_request('/files?action=GetDir', [
        'path' => $path,
        'p' => 1,
        'showRow' => 500,
        'sort' => 'name',
        'reverse' => 'False',
    ]);

    if (empty($api['ok'])) {
        return ['ok' => false, 'error' => $api['error'] ?? 'List failed', 'path' => $path];
    }

    $data = $api['data'] ?? [];
    $entries = [];

    // BT format: DIR list + FILES list of [name, size, mtime, accept, user, ...]
    $dirs = $data['DIR'] ?? $data['dirs'] ?? [];
    $files = $data['FILES'] ?? $data['files'] ?? [];
    if (!is_array($dirs)) {
        $dirs = [];
    }
    if (!is_array($files)) {
        $files = [];
    }

    foreach ($dirs as $d) {
        $name = is_array($d) ? (string) ($d[0] ?? $d['name'] ?? '') : (string) $d;
        // Sometimes "name;size;mtime;..."
        if (str_contains($name, ';')) {
            $bits = explode(';', $name);
            $name = $bits[0];
            $mtime = $bits[2] ?? '';
        } else {
            $mtime = is_array($d) ? (string) ($d[2] ?? '') : '';
        }
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }
        $entries[] = [
            'name' => $name,
            'type' => 'dir',
            'size' => 0,
            'mtime' => $mtime,
        ];
    }
    foreach ($files as $f) {
        $name = '';
        $size = 0;
        $mtime = '';
        if (is_array($f) && isset($f[0]) && !isset($f['name'])) {
            $raw = (string) $f[0];
            if (str_contains($raw, ';')) {
                $bits = explode(';', $raw);
                $name = $bits[0];
                $size = (int) ($bits[1] ?? 0);
                $mtime = (string) ($bits[2] ?? '');
            } else {
                $name = $raw;
                $size = (int) ($f[1] ?? 0);
                $mtime = (string) ($f[2] ?? '');
            }
        } elseif (is_array($f)) {
            $name = (string) ($f['name'] ?? $f[0] ?? '');
            $size = (int) ($f['size'] ?? $f[1] ?? 0);
            $mtime = (string) ($f['mtime'] ?? $f[2] ?? '');
        } else {
            $name = (string) $f;
        }
        if ($name === '') {
            continue;
        }
        $entries[] = [
            'name' => $name,
            'type' => 'file',
            'size' => $size,
            'mtime' => $mtime,
        ];
    }

    usort($entries, static function ($a, $b) {
        if ($a['type'] !== $b['type']) {
            return $a['type'] === 'dir' ? -1 : 1;
        }
        return strcasecmp((string) $a['name'], (string) $b['name']);
    });

    return [
        'ok' => true,
        'path' => $path,
        'relative' => ab_files_relative_to_root($root, $path),
        'root' => $root,
        'entries' => $entries,
    ];
}

/**
 * @return array{ok:bool,error?:string,content?:string,encoding?:string,path?:string,size?:int}
 */
function ab_files_read(int $serviceId, int $customerId, string $relative): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'File server not configured'];
    }
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $res = ab_files_resolve((string) $base['root'], $relative);
    if (empty($res['ok'])) {
        return $res;
    }
    $path = (string) $res['path'];

    $api = ab_aapanel_request('/files?action=GetFileBody', [
        'path' => $path,
    ]);
    if (empty($api['ok'])) {
        return ['ok' => false, 'error' => $api['error'] ?? 'Read failed'];
    }
    $data = $api['data'] ?? [];
    $content = '';
    $encoding = 'utf-8';
    if (is_array($data)) {
        $content = (string) ($data['data'] ?? $data['body'] ?? $data['msg'] ?? '');
        // Sometimes status true and data is the body string nested
        if ($content === '' && isset($data['msg']) && is_string($data['msg']) && strlen($data['msg']) > 20) {
            // ignore short error msgs
        }
        $encoding = (string) ($data['encoding'] ?? 'utf-8');
        // BT returns: {"status":true,"only_read":false,"size":123,"data":"...","encoding":"utf-8"}
        if (isset($data['data']) && is_string($data['data'])) {
            $content = $data['data'];
        }
    }
    $size = strlen($content);
    if ($size > ab_files_max_edit_bytes()) {
        return ['ok' => false, 'error' => 'File too large to edit in browser (max 512KB)', 'size' => $size];
    }
    return [
        'ok' => true,
        'content' => $content,
        'encoding' => $encoding,
        'path' => $path,
        'relative' => ab_files_relative_to_root((string) $base['root'], $path),
        'size' => $size,
    ];
}

/**
 * @return array{ok:bool,error?:string}
 */
function ab_files_write(int $serviceId, int $customerId, string $relative, string $content, string $encoding = 'utf-8'): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'File server not configured'];
    }
    if (strlen($content) > ab_files_max_edit_bytes()) {
        return ['ok' => false, 'error' => 'Content too large'];
    }
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $res = ab_files_resolve((string) $base['root'], $relative);
    if (empty($res['ok'])) {
        return $res;
    }
    $path = (string) $res['path'];
    // Block dangerous system files only if somehow outside — jail already applied
    $api = ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $path,
        'data' => $content,
        'encoding' => $encoding !== '' ? $encoding : 'utf-8',
    ]);
    if (empty($api['ok'])) {
        return ['ok' => false, 'error' => $api['error'] ?? 'Save failed'];
    }
    return ['ok' => true];
}

function ab_files_mkdir(int $serviceId, int $customerId, string $relative, string $name): array
{
    $name = trim($name);
    if ($name === '' || str_contains($name, '/') || str_contains($name, '\\') || $name === '.' || $name === '..') {
        return ['ok' => false, 'error' => 'Invalid folder name'];
    }
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $parent = ab_files_resolve((string) $base['root'], $relative);
    if (empty($parent['ok'])) {
        return $parent;
    }
    $path = ab_files_normalize_path((string) $parent['path'] . '/' . $name);
    $check = ab_files_resolve((string) $base['root'], ab_files_relative_to_root((string) $base['root'], $path));
    if (empty($check['ok'])) {
        return ['ok' => false, 'error' => 'Invalid path'];
    }
    $api = ab_aapanel_request('/files?action=CreateDir', [
        'path' => $path,
    ]);
    if (empty($api['ok'])) {
        return ['ok' => false, 'error' => $api['error'] ?? 'Create folder failed'];
    }
    return ['ok' => true];
}

function ab_files_create_file(int $serviceId, int $customerId, string $relative, string $name): array
{
    $name = trim($name);
    if ($name === '' || str_contains($name, '/') || str_contains($name, '\\')) {
        return ['ok' => false, 'error' => 'Invalid file name'];
    }
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $parent = ab_files_resolve((string) $base['root'], $relative);
    if (empty($parent['ok'])) {
        return $parent;
    }
    $path = ab_files_normalize_path((string) $parent['path'] . '/' . $name);
    $api = ab_aapanel_request('/files?action=CreateFile', [
        'path' => $path,
    ]);
    if (empty($api['ok'])) {
        return ['ok' => false, 'error' => $api['error'] ?? 'Create file failed'];
    }
    return ['ok' => true];
}

function ab_files_delete(int $serviceId, int $customerId, string $relative, bool $isDir = false): array
{
    if ($relative === '' || $relative === '/') {
        return ['ok' => false, 'error' => 'Cannot delete project root'];
    }
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $res = ab_files_resolve((string) $base['root'], $relative);
    if (empty($res['ok'])) {
        return $res;
    }
    $path = (string) $res['path'];
    if ($path === (string) $base['root']) {
        return ['ok' => false, 'error' => 'Cannot delete project root'];
    }
    $action = $isDir ? 'DeleteDir' : 'DeleteFile';
    $api = ab_aapanel_request('/files?action=' . $action, [
        'path' => $path,
    ]);
    // Try alternate if needed
    if (empty($api['ok']) && !$isDir) {
        $api = ab_aapanel_request('/files?action=DeleteDir', ['path' => $path]);
    }
    if (empty($api['ok'])) {
        return ['ok' => false, 'error' => $api['error'] ?? 'Delete failed'];
    }
    return ['ok' => true];
}

/**
 * Upload file contents to path (filename in relative dir).
 * @return array{ok:bool,error?:string}
 */
function ab_files_upload(int $serviceId, int $customerId, string $relativeDir, string $filename, string $binary): array
{
    $filename = basename(str_replace('\\', '/', $filename));
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return ['ok' => false, 'error' => 'Invalid file name'];
    }
    if (strlen($binary) > ab_files_max_upload_bytes()) {
        return ['ok' => false, 'error' => 'File too large (max 20MB)'];
    }
    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return $base;
    }
    $parent = ab_files_resolve((string) $base['root'], $relativeDir);
    if (empty($parent['ok'])) {
        return $parent;
    }
    $destDir = (string) $parent['path'];
    $fullPath = ab_files_normalize_path($destDir . '/' . $filename);
    $check = ab_files_resolve((string) $base['root'], ab_files_relative_to_root((string) $base['root'], $fullPath));
    if (empty($check['ok'])) {
        return ['ok' => false, 'error' => 'Invalid upload path'];
    }

    // Create empty file then save body (works for text + small binary as latin1-ish)
    // Prefer UploadFile multipart if available
    $cfg = ab_aapanel_config();
    $uploadResult = ab_aapanel_upload_file($destDir, $filename, $binary);
    if (!empty($uploadResult['ok'])) {
        return ['ok' => true];
    }

    // Fallback: create + write (best for text)
    ab_aapanel_request('/files?action=CreateFile', ['path' => $fullPath]);
    $api = ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $fullPath,
        'data' => $binary,
        'encoding' => 'utf-8',
    ]);
    if (empty($api['ok'])) {
        return ['ok' => false, 'error' => $uploadResult['error'] ?? $api['error'] ?? 'Upload failed'];
    }
    return ['ok' => true];
}

/**
 * Multipart upload to aaPanel.
 */
function ab_aapanel_upload_file(string $remoteDir, string $filename, string $binary): array
{
    $cfg = ab_aapanel_config();
    if ($cfg['url'] === '' || $cfg['api_key'] === '') {
        return ['ok' => false, 'error' => 'aaPanel not configured'];
    }
    $requestTime = (string) time();
    $requestToken = md5($requestTime . '' . md5($cfg['api_key']));
    $url = $cfg['url'] . '/files?action=UploadFile';

    $boundary = '----AbBound' . bin2hex(random_bytes(8));
    $body = '';
    $fields = [
        'request_time' => $requestTime,
        'request_token' => $requestToken,
        'f_path' => $remoteDir,
        'f_name' => $filename,
        'f_size' => (string) strlen($binary),
        'f_start' => '0',
    ];
    foreach ($fields as $k => $v) {
        $body .= "--{$boundary}\r\n";
        $body .= 'Content-Disposition: form-data; name="' . $k . "\"\r\n\r\n";
        $body .= $v . "\r\n";
    }
    $body .= "--{$boundary}\r\n";
    $body .= 'Content-Disposition: form-data; name="blob"; filename="' . $filename . "\"\r\n";
    $body .= "Content-Type: application/octet-stream\r\n\r\n";
    $body .= $binary . "\r\n";
    $body .= "--{$boundary}--\r\n";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => max(60, $cfg['timeout']),
        CURLOPT_SSL_VERIFYPEER => $cfg['verify_ssl'],
        CURLOPT_SSL_VERIFYHOST => $cfg['verify_ssl'] ? 2 : 0,
        CURLOPT_HTTPHEADER => [
            'Content-Type: multipart/form-data; boundary=' . $boundary,
            'User-Agent: ArmorbulletHost-Files/1.0',
        ],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['ok' => false, 'error' => $err ?: 'Upload curl failed'];
    }
    $data = json_decode((string) $raw, true);
    if (is_array($data) && (($data['status'] ?? null) === false || ($data['status'] ?? null) === 0)) {
        return ['ok' => false, 'error' => (string) ($data['msg'] ?? 'Upload rejected')];
    }
    // Some panels return true or "ok"
    if (is_array($data) && (($data['status'] ?? true) === true || !empty($data['msg']))) {
        return ['ok' => true, 'data' => $data];
    }
    if (trim((string) $raw) === 'true' || str_contains((string) $raw, '"status":true')) {
        return ['ok' => true];
    }
    return ['ok' => false, 'error' => 'Upload failed', 'raw' => mb_substr((string) $raw, 0, 200)];
}

function ab_files_format_size(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 1) . ' MB';
}

function ab_files_is_editable(string $name): bool
{
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $allow = [
        'txt', 'md', 'html', 'htm', 'css', 'js', 'json', 'xml', 'php', 'phtml',
        'env', 'ini', 'conf', 'config', 'yml', 'yaml', 'ts', 'tsx', 'jsx', 'vue',
        'py', 'go', 'rs', 'java', 'rb', 'sh', 'bash', 'sql', 'log', 'svg', 'htaccess',
        ' twig', 'blade.php',
    ];
    if ($ext === '' && (str_starts_with($name, '.') || $name === 'Dockerfile' || $name === 'Makefile')) {
        return true;
    }
    if ($name === '.htaccess' || $name === 'wp-config.php') {
        return true;
    }
    return in_array($ext, array_map('trim', $allow), true);
}
