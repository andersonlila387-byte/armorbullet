<?php
/**
 * Customer session + auth helpers (separate from admin_* keys).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $config = ab_config();
    session_name($config['session_name'] ?? 'ab_host_sess');
    session_start();
}

if (!function_exists('ab_h')) {
    function ab_h(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ab_csrf_token')) {
    function ab_csrf_token(): string
    {
        ab_session_start();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }
}

if (!function_exists('ab_csrf_check')) {
    function ab_csrf_check(?string $token): bool
    {
        ab_session_start();
        return is_string($token)
            && !empty($_SESSION['csrf'])
            && hash_equals((string) $_SESSION['csrf'], $token);
    }
}

if (!function_exists('ab_flash')) {
    function ab_flash(string $type, string $message): void
    {
        ab_session_start();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('ab_take_flash')) {
    function ab_take_flash(): ?array
    {
        ab_session_start();
        if (empty($_SESSION['flash'])) {
            return null;
        }
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
}

function ab_customer_logged_in(): bool
{
    ab_session_start();
    return !empty($_SESSION['customer_id']);
}

/** @return array<string,mixed>|null */
function ab_customer(): ?array
{
    ab_session_start();
    if (empty($_SESSION['customer_id'])) {
        return null;
    }
    static $cache = null;
    static $cacheId = null;
    $id = (int) $_SESSION['customer_id'];
    if ($cache !== null && $cacheId === $id) {
        return $cache;
    }
    try {
        $stmt = ab_db()->prepare(
            'SELECT id, name, email, phone, is_active, created_at, last_login_at
             FROM customers WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || !(int) $row['is_active']) {
            ab_customer_logout();
            return null;
        }
        $cache = $row;
        $cacheId = $id;
        return $row;
    } catch (Throwable $e) {
        error_log('ab_customer: ' . $e->getMessage());
        return null;
    }
}

/**
 * Only allow same-site relative paths under this app (anti open-redirect).
 */
function ab_safe_return_url(?string $url, ?string $fallback = null): string
{
    $fallback = $fallback ?? ab_account_url();
    $url = trim((string) $url);
    if ($url === '') {
        return $fallback;
    }
    // Relative app path only (keeps query string / fragment)
    if ($url[0] !== '/' || str_starts_with($url, '//')) {
        return $fallback;
    }
    $base = rtrim(ab_base_path(), '/');
    // Must stay under /hosting (or configured base)
    if ($base !== '' && $url !== $base && !str_starts_with($url, $base . '/')) {
        return $fallback;
    }
    // Block auth loops
    if (str_contains($url, '/auth/login') || str_contains($url, '/auth/signup')) {
        return $fallback;
    }
    return $url;
}

/** Remember where the user was (session backup if query string is dropped). */
function ab_set_intended_url(?string $url = null): void
{
    ab_session_start();
    $url = $url ?? (string) ($_SERVER['REQUEST_URI'] ?? '');
    $safe = ab_safe_return_url($url, '');
    if ($safe !== '') {
        $_SESSION['intended_url'] = $safe;
    }
}

function ab_take_intended_url(?string $fallback = null): string
{
    ab_session_start();
    $fromSession = (string) ($_SESSION['intended_url'] ?? '');
    unset($_SESSION['intended_url']);
    if ($fromSession !== '') {
        return ab_safe_return_url($fromSession, $fallback);
    }
    return $fallback ?? ab_account_url();
}

/**
 * Resolve post-login/signup destination from request + session.
 */
function ab_resolve_return_url(): string
{
    ab_session_start();
    $candidates = [
        (string) ($_POST['redirect'] ?? ''),
        (string) ($_GET['redirect'] ?? ''),
        (string) ($_POST['next'] ?? ''),
        (string) ($_GET['next'] ?? ''),
        (string) ($_SESSION['intended_url'] ?? ''),
    ];
    foreach ($candidates as $c) {
        if (trim($c) === '') {
            continue;
        }
        $safe = ab_safe_return_url($c, '');
        if ($safe !== '') {
            unset($_SESSION['intended_url']);
            return $safe;
        }
    }
    unset($_SESSION['intended_url']);
    return ab_account_url();
}

function ab_require_customer(): void
{
    if (!ab_customer_logged_in() || !ab_customer()) {
        ab_flash('error', 'Please sign in to continue. Your session may have expired.');
        $here = (string) ($_SERVER['REQUEST_URI'] ?? ab_account_url());
        ab_set_intended_url($here);
        $login = ab_auth_url('login');
        header('Location: ' . $login . '?redirect=' . rawurlencode(ab_safe_return_url($here, ab_account_url())));
        exit;
    }
}

function ab_customer_login(array $customer): void
{
    ab_session_start();
    // Keep cart / intended_url when rotating session id
    session_regenerate_id(true);
    $_SESSION['customer_id'] = (int) $customer['id'];
    $_SESSION['customer_name'] = $customer['name'];
    $_SESSION['customer_email'] = $customer['email'];
    try {
        ab_db()->prepare('UPDATE customers SET last_login_at = NOW() WHERE id = ?')
            ->execute([(int) $customer['id']]);
    } catch (Throwable $e) {
        // non-fatal
    }
}

function ab_customer_logout(): void
{
    ab_session_start();
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email']);
    // Keep cart so guest can still check out after re-login on same browser
}

function ab_redirect_if_customer(): void
{
    if (ab_customer_logged_in() && ab_customer()) {
        header('Location: ' . ab_resolve_return_url());
        exit;
    }
}

/**
 * Password strength: min 8, letter + number.
 */
function ab_password_ok(string $password): bool
{
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return false;
    }
    return true;
}

function ab_base_path(): string
{
    // Derived from config so this works both locally (app_url includes the
    // /hosting subfolder under XAMPP) and in production (app_url is just the
    // domain root, no subfolder) — same pattern as admin/_bootstrap.php and
    // support/_bootstrap.php already use successfully.
    return rtrim((string) (ab_config()['app_url'] ?? ''), '/');
}

/** Strip .php from public URLs (clean paths). */
function ab_clean_path(string $path): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return '';
    }
    $query = '';
    if (str_contains($path, '?')) {
        [$path, $query] = explode('?', $path, 2);
        $query = '?' . $query;
    }
    if (str_ends_with($path, '.php')) {
        $path = substr($path, 0, -4);
    }
    // index → directory style
    if ($path === 'index' || str_ends_with($path, '/index')) {
        $path = $path === 'index' ? '' : substr($path, 0, -5);
    }
    return $path . $query;
}

function ab_auth_url(string $path = ''): string
{
    $clean = ab_clean_path($path);
    $base = rtrim(ab_base_path(), '/') . '/auth';
    return $clean === '' ? $base : $base . '/' . $clean;
}

function ab_account_url(string $path = ''): string
{
    $clean = ab_clean_path($path);
    $base = rtrim(ab_base_path(), '/') . '/account';
    return $clean === '' ? $base . '/' : $base . '/' . $clean;
}

function ab_url(string $path = ''): string
{
    $clean = ab_clean_path($path);
    $base = rtrim(ab_base_path(), '/');
    return $clean === '' ? $base . '/' : $base . '/' . $clean;
}
