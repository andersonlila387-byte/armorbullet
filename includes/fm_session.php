<?php
/**
 * Expiring file-manager access tokens (Hostinger-style).
 * URL works only while token is valid: absolute TTL + idle timeout.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/projects.php';

/** Absolute max lifetime of an FM link (seconds) */
function ab_fm_absolute_ttl(): int
{
    return (int) (ab_config()['fm']['absolute_ttl'] ?? 3600); // 1 hour
}

/** Idle timeout — no request within this window expires the link */
function ab_fm_idle_ttl(): int
{
    return (int) (ab_config()['fm']['idle_ttl'] ?? 900); // 15 minutes
}

function ab_fm_boot(): void
{
    ab_session_start();
    if (!isset($_SESSION['fm_tokens']) || !is_array($_SESSION['fm_tokens'])) {
        $_SESSION['fm_tokens'] = [];
    }
    ab_fm_gc();
}

/** Drop expired tokens */
function ab_fm_gc(): void
{
    ab_session_start();
    $now = time();
    foreach ($_SESSION['fm_tokens'] ?? [] as $tok => $row) {
        if (!is_array($row)) {
            unset($_SESSION['fm_tokens'][$tok]);
            continue;
        }
        $exp = (int) ($row['expires_at'] ?? 0);
        $last = (int) ($row['last_active'] ?? 0);
        $idle = (int) ($row['idle_ttl'] ?? ab_fm_idle_ttl());
        if ($exp < $now || ($last > 0 && ($now - $last) > $idle)) {
            unset($_SESSION['fm_tokens'][$tok]);
        }
    }
}

/**
 * Create a short-lived FM access token for a service the customer owns.
 * @return array{ok:bool,token?:string,url?:string,expires_at?:int,error?:string}
 */
function ab_fm_issue_token(int $serviceId, int $customerId): array
{
    ab_fm_boot();
    $project = ab_project_get($serviceId, $customerId);
    if (!$project) {
        return ['ok' => false, 'error' => 'Project not found'];
    }

    $token = bin2hex(random_bytes(24)); // 48 hex chars
    $now = time();
    $abs = ab_fm_absolute_ttl();
    $idle = ab_fm_idle_ttl();

    $_SESSION['fm_tokens'][$token] = [
        'service_id' => $serviceId,
        'customer_id' => $customerId,
        'created_at' => $now,
        'expires_at' => $now + $abs,
        'last_active' => $now,
        'idle_ttl' => $idle,
    ];

    // Keep session bag small — max 10 live tokens
    if (count($_SESSION['fm_tokens']) > 10) {
        $tokens = $_SESSION['fm_tokens'];
        uasort($tokens, static fn ($a, $b) => ($a['created_at'] ?? 0) <=> ($b['created_at'] ?? 0));
        while (count($tokens) > 10) {
            $k = array_key_first($tokens);
            if ($k === null) {
                break;
            }
            unset($tokens[$k]);
        }
        $_SESSION['fm_tokens'] = $tokens;
    }

    $url = ab_fm_public_url($token);
    return [
        'ok' => true,
        'token' => $token,
        'url' => $url,
        'expires_at' => $now + $abs,
        'idle_ttl' => $idle,
    ];
}

function ab_fm_public_url(string $token): string
{
    // Outside account/ — dedicated panel tool URL
    if (function_exists('ab_url')) {
        return ab_url('panel/fm') . '?t=' . rawurlencode($token);
    }
    $base = rtrim((string) (ab_config()['app_url'] ?? '/hosting'), '/');
    $base = preg_replace('#/public/?$#', '', $base) ?: $base;
    return $base . '/panel/fm?t=' . rawurlencode($token);
}

/**
 * Validate token + refresh idle timer.
 * @return array{ok:bool,service_id?:int,customer_id?:int,expires_at?:int,error?:string,seconds_left?:int}
 */
function ab_fm_validate_token(?string $token, bool $touch = true): array
{
    ab_fm_boot();
    $token = trim((string) $token);
    if ($token === '' || !preg_match('/^[a-f0-9]{32,64}$/i', $token)) {
        return ['ok' => false, 'error' => 'Invalid or missing file manager link'];
    }
    if (empty($_SESSION['fm_tokens'][$token]) || !is_array($_SESSION['fm_tokens'][$token])) {
        return ['ok' => false, 'error' => 'This file manager link has expired or is invalid'];
    }
    $row = $_SESSION['fm_tokens'][$token];
    $now = time();
    $exp = (int) ($row['expires_at'] ?? 0);
    $last = (int) ($row['last_active'] ?? 0);
    $idle = (int) ($row['idle_ttl'] ?? ab_fm_idle_ttl());

    if ($exp < $now) {
        unset($_SESSION['fm_tokens'][$token]);
        return ['ok' => false, 'error' => 'This file manager session expired (time limit)'];
    }
    if ($last > 0 && ($now - $last) > $idle) {
        unset($_SESSION['fm_tokens'][$token]);
        return ['ok' => false, 'error' => 'This file manager session expired (inactive too long)'];
    }

    // Must still match logged-in customer
    if (!ab_customer_logged_in()) {
        return ['ok' => false, 'error' => 'Please sign in again'];
    }
    $cust = ab_customer();
    if (!$cust || (int) $cust['id'] !== (int) ($row['customer_id'] ?? 0)) {
        unset($_SESSION['fm_tokens'][$token]);
        return ['ok' => false, 'error' => 'Session does not match this link'];
    }

    if ($touch) {
        $_SESSION['fm_tokens'][$token]['last_active'] = $now;
    }

    $secondsLeft = min($exp - $now, $idle - ($now - ($touch ? $now : $last)));
    // actual remaining = min(absolute left, idle left from last_active)
    $absLeft = $exp - $now;
    $idleLeft = $idle - ($now - (int) $_SESSION['fm_tokens'][$token]['last_active']);
    $secondsLeft = max(0, min($absLeft, $idleLeft));

    return [
        'ok' => true,
        'service_id' => (int) $row['service_id'],
        'customer_id' => (int) $row['customer_id'],
        'expires_at' => $exp,
        'seconds_left' => $secondsLeft,
        'absolute_left' => $absLeft,
        'idle_ttl' => $idle,
    ];
}

function ab_fm_revoke_token(?string $token): void
{
    ab_fm_boot();
    $token = trim((string) $token);
    unset($_SESSION['fm_tokens'][$token]);
}
