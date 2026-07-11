<?php
/**
 * Login history + IP blocking, shared by admin and customer auth.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * The connecting socket's address only — deliberately does NOT trust
 * X-Forwarded-For (trivially spoofable by any client, which would make
 * IP blocking bypassable). If this app sits behind a trusted reverse
 * proxy in production, set that proxy to write the real client IP into
 * REMOTE_ADDR (most proxies support this) rather than trusting a header here.
 */
function ab_client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function ab_record_login(string $actorType, ?int $actorId, string $email, bool $success, string $reason = ''): void
{
    try {
        ab_db()->prepare(
            'INSERT INTO login_history (actor_type, actor_id, email, ip, user_agent, success, reason)
             VALUES (?,?,?,?,?,?,?)'
        )->execute([
            $actorType,
            $actorId,
            $email !== '' ? mb_substr($email, 0, 190) : null,
            ab_client_ip(),
            mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
            $success ? 1 : 0,
            $reason !== '' ? $reason : null,
        ]);
    } catch (Throwable $e) {
        error_log('ab_record_login: ' . $e->getMessage());
    }
}

/**
 * @return list<array<string,mixed>>
 */
function ab_login_history(int $limit = 100, ?string $actorType = null): array
{
    try {
        $sql = 'SELECT * FROM login_history WHERE 1=1';
        $params = [];
        if ($actorType !== null) {
            $sql .= ' AND actor_type = ?';
            $params[] = $actorType;
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . max(1, min(500, $limit));
        $stmt = ab_db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function ab_is_ip_blocked(string $ip): bool
{
    try {
        $stmt = ab_db()->prepare('SELECT 1 FROM ip_blocks WHERE ip = ? LIMIT 1');
        $stmt->execute([$ip]);
        return (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function ab_block_ip(string $ip, string $reason, ?int $blockedBy): bool
{
    $ip = trim($ip);
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }
    try {
        ab_db()->prepare('INSERT IGNORE INTO ip_blocks (ip, reason, blocked_by) VALUES (?,?,?)')
            ->execute([$ip, $reason !== '' ? $reason : null, $blockedBy]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function ab_unblock_ip(string $ip): bool
{
    try {
        ab_db()->prepare('DELETE FROM ip_blocks WHERE ip = ?')->execute([$ip]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * @return list<array<string,mixed>>
 */
function ab_ip_blocks_list(): array
{
    try {
        return ab_db()->query('SELECT * FROM ip_blocks ORDER BY id DESC')->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}
