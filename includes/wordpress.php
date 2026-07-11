<?php
/**
 * One-click WordPress install + cPanel/Hostinger-style auto-login (SSO token).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aapanel.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/mail.php';

function ab_wp_is_installed_meta(array $meta): bool
{
    return !empty($meta['wordpress']['installed']);
}

/**
 * Install WordPress into a hosting service path via aaPanel.
 *
 * @param array{title?:string,admin_user?:string,admin_email?:string,admin_pass?:string} $opts
 * @return array{ok:bool,error?:string,meta?:array,admin_url?:string}
 */
function ab_wp_install(int $serviceId, int $customerId, array $opts = []): array
{
    if (!ab_aapanel_configured()) {
        return ['ok' => false, 'error' => 'aaPanel is not configured'];
    }

    $base = ab_files_service_root($serviceId, $customerId);
    if (empty($base['ok'])) {
        return ['ok' => false, 'error' => $base['error'] ?? 'Site path not found'];
    }
    /** @var array $project */
    $project = $base['project'];
    $root = (string) $base['root'];
    $meta = is_array($project['meta'] ?? null) ? $project['meta'] : [];

    if (ab_wp_is_installed_meta($meta) && empty($opts['force'])) {
        return [
            'ok' => true,
            'meta' => $meta,
            'admin_url' => ab_wp_admin_url($project, $meta),
            'error' => 'already_installed',
        ];
    }

    $db = is_array($meta['database'] ?? null) ? $meta['database'] : null;
    if (!$db || empty($db['name']) || empty($db['user']) || empty($db['password'])) {
        // Try create DB if missing
        $dbUser = 'd' . ab_aapanel_slug((string) $customerId . $serviceId, 10);
        $dbPass = ab_aapanel_random_password(14);
        $created = ab_aapanel_add_database($dbUser, $dbUser, $dbPass, 'WP svc ' . $serviceId);
        if (empty($created['ok'])) {
            return ['ok' => false, 'error' => 'No database on this site. Provision hosting first. ' . ($created['error'] ?? '')];
        }
        $db = $created['database'];
        $meta['database'] = $db;
    }

    $domain = (string) ($project['domain'] ?? $meta['domain'] ?? $meta['site_name'] ?? '');
    if ($domain === '') {
        $domain = basename($root);
    }

    $adminUser = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($opts['admin_user'] ?? 'admin')) ?: 'admin';
    $adminPass = (string) ($opts['admin_pass'] ?? ab_aapanel_random_password(16));
    $adminEmail = (string) ($opts['admin_email'] ?? '');
    if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        try {
            $st = ab_db()->prepare('SELECT email FROM customers WHERE id = ?');
            $st->execute([$customerId]);
            $adminEmail = (string) ($st->fetchColumn() ?: 'admin@' . $domain);
        } catch (Throwable $e) {
            $adminEmail = 'admin@' . $domain;
        }
    }
    $title = trim((string) ($opts['title'] ?? 'My Site'));
    if ($title === '') {
        $title = 'My Site';
    }

    $tmpZip = '/tmp/wordpress-latest-' . $serviceId . '-' . time() . '.zip';
    $dl = ab_aapanel_download_file('https://wordpress.org/latest.zip', '/tmp', basename($tmpZip));
    // DownloadFile path variants — some panels want path as directory only
    if (empty($dl['ok'])) {
        $dl = ab_aapanel_download_file('https://wordpress.org/latest.zip', '/tmp/', 'wordpress-latest.zip');
        $tmpZip = '/tmp/wordpress-latest.zip';
    }
    if (empty($dl['ok'])) {
        // Shell fallback
        $cmd = 'cd /tmp && curl -fsSL -o wp' . $serviceId . '.zip https://wordpress.org/latest.zip';
        $sh = ab_aapanel_exec($cmd);
        if (empty($sh['ok'])) {
            return ['ok' => false, 'error' => 'Could not download WordPress: ' . ($dl['error'] ?? $sh['error'] ?? '')];
        }
        $tmpZip = '/tmp/wp' . $serviceId . '.zip';
    }

    // Unzip into temp then move wordpress/* to root (avoid nested wordpress/ folder)
    $tmpDir = '/tmp/wp-extract-' . $serviceId;
    ab_aapanel_exec('rm -rf ' . escapeshellarg($tmpDir) . ' && mkdir -p ' . escapeshellarg($tmpDir));
    $uz = ab_aapanel_unzip($tmpZip, $tmpDir);
    if (empty($uz['ok'])) {
        ab_aapanel_exec('cd ' . escapeshellarg($tmpDir) . ' && unzip -qo ' . escapeshellarg($tmpZip));
    }
    // Copy files into site root (do not wipe unrelated if force not set — for fresh sites OK)
    $copy = ab_aapanel_exec(
        'if [ -d ' . escapeshellarg($tmpDir . '/wordpress') . ' ]; then ' .
        'cp -a ' . escapeshellarg($tmpDir . '/wordpress/.') . ' ' . escapeshellarg($root . '/') . '; ' .
        'else cp -a ' . escapeshellarg($tmpDir . '/.') . ' ' . escapeshellarg($root . '/') . '; fi'
    );
    if (empty($copy['ok'])) {
        // still continue — some ExecShell return odd status
        error_log('wp copy: ' . ($copy['error'] ?? ''));
    }

    // Salts
    $salts = ab_wp_generate_salts();
    $dbHost = 'localhost';
    $dbName = addslashes((string) $db['name']);
    $dbUser = addslashes((string) $db['user']);
    $dbPass = addslashes((string) $db['password']);
    $tablePrefix = 'wp_';

    $wpConfig = "<?php\n"
        . "define('DB_NAME', '{$dbName}');\n"
        . "define('DB_USER', '{$dbUser}');\n"
        . "define('DB_PASSWORD', '{$dbPass}');\n"
        . "define('DB_HOST', '{$dbHost}');\n"
        . "define('DB_CHARSET', 'utf8mb4');\n"
        . "define('DB_COLLATE', '');\n"
        . $salts . "\n"
        . "\$table_prefix = '{$tablePrefix}';\n"
        . "define('WP_DEBUG', false);\n"
        . "if ( ! defined( 'ABSPATH' ) ) define( 'ABSPATH', __DIR__ . '/' );\n"
        . "require_once ABSPATH . 'wp-settings.php';\n";

    $cfgWrite = ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $root . '/wp-config.php',
        'data' => $wpConfig,
        'encoding' => 'utf-8',
    ], ['timeout' => 60]);
    if (empty($cfgWrite['ok'])) {
        // Create file first
        ab_aapanel_request('/files?action=CreateFile', ['path' => $root . '/wp-config.php']);
        $cfgWrite = ab_aapanel_request('/files?action=SaveFileBody', [
            'path' => $root . '/wp-config.php',
            'data' => $wpConfig,
            'encoding' => 'utf-8',
        ], ['timeout' => 60]);
    }
    if (empty($cfgWrite['ok'])) {
        return ['ok' => false, 'error' => 'Could not write wp-config.php: ' . ($cfgWrite['error'] ?? '')];
    }

    // Install via wp-cli if present, else PHP installer script
    $url = ab_wp_site_url($domain);
    $install = ab_wp_run_core_install($root, $url, $title, $adminUser, $adminPass, $adminEmail);
    if (empty($install['ok'])) {
        return ['ok' => false, 'error' => $install['error'] ?? 'WordPress core install failed'];
    }

    // MU-plugin for auto-login
    $mu = ab_wp_install_sso_plugin($root);
    if (empty($mu['ok'])) {
        error_log('wp sso plugin: ' . ($mu['error'] ?? ''));
    }

    $meta['stack'] = 'wordpress';
    $meta['stack_set_at'] = date('c');
    $meta['project_name'] = $meta['project_name'] ?? $title;
    $meta['wordpress'] = [
        'installed' => true,
        'installed_at' => date('c'),
        'admin_user' => $adminUser,
        // Store password encrypted-ish (base64 not real encryption — better than plain for casual eyes)
        'admin_pass_enc' => base64_encode($adminPass),
        'admin_email' => $adminEmail,
        'title' => $title,
        'table_prefix' => $tablePrefix,
        'version' => 'latest',
    ];
    $meta['database'] = $db;

    try {
        ab_db()->prepare('UPDATE customer_services SET meta_json = ?, label = ? WHERE id = ? AND customer_id = ?')
            ->execute([
                json_encode($meta),
                $title . ' (WordPress)',
                $serviceId,
                $customerId,
            ]);
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Installed but could not save meta'];
    }

    ab_notify(
        $customerId,
        'WordPress installed — ' . $title,
        'Admin user: ' . $adminUser . '. Use “Login to WordPress” for one-click admin access.',
        'wordpress',
        '../panel/wp?id=' . $serviceId
    );

    try {
        require_once __DIR__ . '/mail.php';
        $st = ab_db()->prepare('SELECT id, name, email FROM customers WHERE id = ?');
        $st->execute([$customerId]);
        $cust = $st->fetch();
        if ($cust) {
            ab_mail_wordpress_ready($cust, $domain, $adminUser, $serviceId);
        }
    } catch (Throwable $e) {
        error_log('wp mail: ' . $e->getMessage());
    }

    // Cleanup temp
    ab_aapanel_exec('rm -rf ' . escapeshellarg($tmpDir) . ' ' . escapeshellarg($tmpZip));

    return [
        'ok' => true,
        'meta' => $meta,
        'admin_url' => ab_wp_admin_url(['domain' => $domain], $meta),
        'admin_user' => $adminUser,
        'admin_pass' => $adminPass,
    ];
}

function ab_wp_site_url(string $domain): string
{
    $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;
    return 'https://' . rtrim($domain, '/');
}

function ab_wp_admin_url(array $project, array $meta = []): string
{
    $domain = (string) ($project['domain'] ?? $meta['domain'] ?? $meta['site_name'] ?? '');
    if ($domain === '') {
        return '';
    }
    return rtrim(ab_wp_site_url($domain), '/') . '/wp-admin/';
}

function ab_wp_generate_salts(): string
{
    $keys = [
        'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY',
        'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT',
    ];
    $out = '';
    foreach ($keys as $k) {
        $out .= "define('" . $k . "', '" . addslashes(bin2hex(random_bytes(32))) . "');\n";
    }
    return $out;
}

/**
 * Run wp core install on the server.
 */
function ab_wp_run_core_install(
    string $root,
    string $url,
    string $title,
    string $adminUser,
    string $adminPass,
    string $adminEmail
): array {
    $rootEsc = escapeshellarg($root);
    $urlEsc = escapeshellarg($url);
    $titleEsc = escapeshellarg($title);
    $userEsc = escapeshellarg($adminUser);
    $passEsc = escapeshellarg($adminPass);
    $emailEsc = escapeshellarg($adminEmail);

    // Prefer WP-CLI
    $cmd = "cd {$rootEsc} && (command -v wp >/dev/null 2>&1 && wp core is-installed --allow-root 2>/dev/null) "
        . "|| (command -v wp >/dev/null 2>&1 && wp core install --url={$urlEsc} --title={$titleEsc} "
        . "--admin_user={$userEsc} --admin_password={$passEsc} --admin_email={$emailEsc} --skip-email --allow-root) "
        . "&& echo AB_WP_OK";

    $res = ab_aapanel_exec($cmd);
    $raw = json_encode($res['data'] ?? $res);
    if (!empty($res['ok']) && (str_contains($raw, 'AB_WP_OK') || str_contains($raw, 'Success'))) {
        return ['ok' => true];
    }

    // PHP installer script (no wp-cli)
    $installPhp = ab_wp_build_cli_install_script($url, $title, $adminUser, $adminPass, $adminEmail);
    $scriptPath = $root . '/ab-wp-install.php';
    ab_aapanel_request('/files?action=CreateFile', ['path' => $scriptPath]);
    $w = ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $scriptPath,
        'data' => $installPhp,
        'encoding' => 'utf-8',
    ], ['timeout' => 60]);
    if (empty($w['ok'])) {
        return ['ok' => false, 'error' => 'Could not write installer script'];
    }

    $run = ab_aapanel_exec('cd ' . $rootEsc . ' && php ab-wp-install.php && echo AB_WP_OK');
    $raw2 = json_encode($run['data'] ?? $run);
    // Delete installer
    ab_aapanel_request('/files?action=DeleteFile', ['path' => $scriptPath]);

    if (str_contains($raw2, 'AB_WP_OK') || str_contains($raw2, 'SUCCESS')) {
        return ['ok' => true];
    }

    // Last resort: assume files+config are enough and user can finish web install —
    // but try HTTP install via server loopback with Host header
    $http = ab_wp_http_install($root, $domain = parse_url($url, PHP_URL_HOST) ?: '', $title, $adminUser, $adminPass, $adminEmail);
    if (!empty($http['ok'])) {
        return ['ok' => true];
    }

    return [
        'ok' => false,
        'error' => 'Could not complete WP install automatically. Files may be on disk — try Login after manual setup, or reinstall. '
            . ($run['error'] ?? $http['error'] ?? ''),
    ];
}

function ab_wp_build_cli_install_script(
    string $url,
    string $title,
    string $adminUser,
    string $adminPass,
    string $adminEmail
): string {
    // Uses WordPress core install API from within the site
    $u = var_export($url, true);
    $t = var_export($title, true);
    $au = var_export($adminUser, true);
    $ap = var_export($adminPass, true);
    $ae = var_export($adminEmail, true);
    return <<<PHP
<?php
define('WP_INSTALLING', true);
require __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-includes/wp-db.php';
if (is_blog_installed()) { echo "SUCCESS already\\n"; exit(0); }
\$result = wp_install({$t}, {$au}, {$ae}, true, '', {$ap}, '');
if (is_wp_error(\$result)) { fwrite(STDERR, \$result->get_error_message()); exit(1); }
update_option('siteurl', {$u});
update_option('home', {$u});
echo "SUCCESS\\n";
PHP;
}

function ab_wp_http_install(
    string $root,
    string $host,
    string $title,
    string $adminUser,
    string $adminPass,
    string $adminEmail
): array {
    // Execute PHP installer locally on the server via CLI is preferred; HTTP often needs public DNS.
    return ['ok' => false, 'error' => 'HTTP install skipped'];
}

/**
 * Install mu-plugin for one-click auto-login.
 */
function ab_wp_install_sso_plugin(string $root): array
{
    $muDir = $root . '/wp-content/mu-plugins';
    ab_aapanel_exec('mkdir -p ' . escapeshellarg($muDir));

    $plugin = <<<'PHP'
<?php
/**
 * Plugin Name: Armorbullet One-Click Login
 * Description: Temporary SSO from Armorbullet Host panel (Hostinger/cPanel style).
 */
if (!defined('ABSPATH')) { exit; }

add_action('init', function () {
    if (empty($_GET['ab_auto_login']) || empty($_GET['ab_sig'])) {
        return;
    }
    $token = preg_replace('/[^a-f0-9]/', '', (string) $_GET['ab_auto_login']);
    $sig = preg_replace('/[^a-f0-9]/', '', (string) $_GET['ab_sig']);
    if (strlen($token) < 32 || strlen($sig) < 32) {
        return;
    }
    // PHP wrapper so the token is never served as a static download
    $file = WP_CONTENT_DIR . '/.ab-sso-token.php';
    if (!is_readable($file)) {
        return;
    }
    $raw = (string) file_get_contents($file);
    if (preg_match('/AB_SSO_JSON:(.+)$/s', $raw, $m)) {
        $data = json_decode(trim($m[1]), true);
    } else {
        $data = json_decode($raw, true);
    }
    if (!is_array($data)) {
        return;
    }
    $exp = (int) ($data['exp'] ?? 0);
    $hash = (string) ($data['hash'] ?? '');
    $userLogin = (string) ($data['user'] ?? '');
    $secret = (string) ($data['secret'] ?? '');
    if ($exp < time() || $userLogin === '' || $hash === '') {
        @unlink($file);
        @unlink(WP_CONTENT_DIR . '/.ab-sso-token.json');
        return;
    }
    $expectHash = hash('sha256', $token . '|' . $secret);
    $expectSig = hash_hmac('sha256', $token . '|' . $exp . '|' . $userLogin, $secret);
    if (!hash_equals($hash, $expectHash) || !hash_equals($sig, $expectSig)) {
        return;
    }
    // one-time use
    @unlink($file);
    @unlink(WP_CONTENT_DIR . '/.ab-sso-token.json');

    $user = get_user_by('login', $userLogin);
    if (!$user) {
        $users = get_users(['role' => 'administrator', 'number' => 1]);
        $user = $users[0] ?? null;
    }
    if (!$user) {
        return;
    }
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, true, is_ssl());
    do_action('wp_login', $user->user_login, $user);
    wp_safe_redirect(admin_url());
    exit;
}, 1);
PHP;

    $path = $muDir . '/ab-one-click-login.php';
    ab_aapanel_request('/files?action=CreateFile', ['path' => $path]);
    $w = ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $path,
        'data' => $plugin,
        'encoding' => 'utf-8',
    ], ['timeout' => 60]);
    if (empty($w['ok'])) {
        return ['ok' => false, 'error' => $w['error'] ?? 'mu-plugin write failed'];
    }
    return ['ok' => true];
}

/**
 * Create short-lived auto-login URL (like Hostinger / cPanel “Login”).
 * @return array{ok:bool,url?:string,error?:string,expires_in?:int}
 */
function ab_wp_auto_login_url(int $serviceId, int $customerId): array
{
    $project = ab_project_get($serviceId, $customerId);
    if (!$project) {
        return ['ok' => false, 'error' => 'Project not found'];
    }
    $meta = $project['meta'];
    if (!ab_wp_is_installed_meta($meta)) {
        return ['ok' => false, 'error' => 'WordPress is not installed on this site'];
    }

    $rootInfo = ab_files_service_root($serviceId, $customerId);
    if (empty($rootInfo['ok'])) {
        return ['ok' => false, 'error' => $rootInfo['error'] ?? 'No path'];
    }
    $root = (string) $rootInfo['root'];
    $domain = (string) ($project['domain'] ?? $meta['domain'] ?? '');
    if ($domain === '') {
        return ['ok' => false, 'error' => 'No domain on this site'];
    }

    // Ensure SSO plugin present
    ab_wp_install_sso_plugin($root);

    $adminUser = (string) ($meta['wordpress']['admin_user'] ?? 'admin');
    $token = bin2hex(random_bytes(24));
    $secret = bin2hex(random_bytes(16));
    $exp = time() + 120; // 2 minutes — Hostinger-style short link
    $hash = hash('sha256', $token . '|' . $secret);
    $sig = hash_hmac('sha256', $token . '|' . $exp . '|' . $adminUser, $secret);

    $payload = json_encode([
        'hash' => $hash,
        'secret' => $secret,
        'user' => $adminUser,
        'exp' => $exp,
    ]);
    // Not a downloadable static file (Hostinger/cPanel-style short-lived SSO)
    $tokenBody = "<?php\nif (!defined('ABSPATH')) { exit; }\n// AB_SSO_JSON:" . $payload . "\n";

    $tokenFile = $root . '/wp-content/.ab-sso-token.php';
    ab_aapanel_request('/files?action=CreateFile', ['path' => $tokenFile]);
    $w = ab_aapanel_request('/files?action=SaveFileBody', [
        'path' => $tokenFile,
        'data' => $tokenBody,
        'encoding' => 'utf-8',
    ], ['timeout' => 30]);
    if (empty($w['ok'])) {
        return ['ok' => false, 'error' => 'Could not write login token on server'];
    }

    $url = rtrim(ab_wp_site_url($domain), '/') . '/wp-admin/?ab_auto_login=' . rawurlencode($token) . '&ab_sig=' . rawurlencode($sig);

    return [
        'ok' => true,
        'url' => $url,
        'expires_in' => 120,
    ];
}

function ab_wp_admin_password_reveal(array $meta): ?string
{
    $enc = $meta['wordpress']['admin_pass_enc'] ?? null;
    if (!$enc || !is_string($enc)) {
        return null;
    }
    $p = base64_decode($enc, true);
    return $p !== false ? $p : null;
}
