<?php
/**
 * Customer in-app notifications.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_notif_ensure_table(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        ab_db()->exec(
            "CREATE TABLE IF NOT EXISTS notifications (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              customer_id INT UNSIGNED NOT NULL,
              type VARCHAR(40) NOT NULL DEFAULT 'info',
              title VARCHAR(160) NOT NULL,
              body TEXT NULL,
              link VARCHAR(255) NULL,
              is_read TINYINT(1) NOT NULL DEFAULT 0,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              read_at DATETIME NULL,
              KEY idx_notif_customer (customer_id),
              KEY idx_notif_unread (customer_id, is_read)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        error_log('ab_notif_ensure_table: ' . $e->getMessage());
    }
}

/**
 * @return int notification id
 */
function ab_notify(
    int $customerId,
    string $title,
    string $body = '',
    string $type = 'info',
    ?string $link = null
): int {
    ab_notif_ensure_table();
    if ($customerId < 1 || trim($title) === '') {
        return 0;
    }
    $type = preg_replace('/[^a-z0-9_\-]/', '', strtolower($type)) ?: 'info';
    try {
        $stmt = ab_db()->prepare(
            'INSERT INTO notifications (customer_id, type, title, body, link) VALUES (?,?,?,?,?)'
        );
        $stmt->execute([
            $customerId,
            $type,
            mb_substr($title, 0, 160),
            $body !== '' ? $body : null,
            $link,
        ]);
        return (int) ab_db()->lastInsertId();
    } catch (Throwable $e) {
        error_log('ab_notify: ' . $e->getMessage());
        return 0;
    }
}

function ab_notif_unread_count(int $customerId): int
{
    ab_notif_ensure_table();
    try {
        $stmt = ab_db()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE customer_id = ? AND is_read = 0'
        );
        $stmt->execute([$customerId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * @return list<array<string,mixed>>
 */
function ab_notif_list(int $customerId, int $limit = 30, bool $unreadOnly = false): array
{
    ab_notif_ensure_table();
    $limit = max(1, min(100, $limit));
    try {
        $sql = 'SELECT id, type, title, body, link, is_read, created_at, read_at
                FROM notifications WHERE customer_id = ?';
        if ($unreadOnly) {
            $sql .= ' AND is_read = 0';
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . $limit;
        $stmt = ab_db()->prepare($sql);
        $stmt->execute([$customerId]);
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function ab_notif_mark_read(int $customerId, int $id): bool
{
    ab_notif_ensure_table();
    try {
        $stmt = ab_db()->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE id = ? AND customer_id = ? AND is_read = 0'
        );
        $stmt->execute([$id, $customerId]);
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function ab_notif_mark_all_read(int $customerId): int
{
    ab_notif_ensure_table();
    try {
        $stmt = ab_db()->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE customer_id = ? AND is_read = 0'
        );
        $stmt->execute([$customerId]);
        return $stmt->rowCount();
    } catch (Throwable $e) {
        return 0;
    }
}

function ab_notif_time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . 'd ago';
    }
    return date('M j, Y', $ts);
}
