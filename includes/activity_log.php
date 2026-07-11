<?php
/**
 * Admin activity log — write-only helper, never throws (logging must not break the request).
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_log_activity(
    ?int $adminId,
    string $adminName,
    string $action,
    string $entityType = '',
    string|int|null $entityId = null,
    string $description = ''
): void {
    try {
        ab_db()->prepare(
            'INSERT INTO activity_log (admin_id, admin_name, action, entity_type, entity_id, description, ip)
             VALUES (?,?,?,?,?,?,?)'
        )->execute([
            $adminId,
            $adminName !== '' ? $adminName : null,
            $action,
            $entityType !== '' ? $entityType : null,
            $entityId !== null ? (string) $entityId : null,
            $description !== '' ? $description : null,
            function_exists('ab_client_ip') ? ab_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? null),
        ]);
    } catch (Throwable $e) {
        error_log('ab_log_activity: ' . $e->getMessage());
    }
}

/**
 * @return list<array<string,mixed>>
 */
function ab_activity_list(int $limit = 100, ?int $adminId = null, ?string $action = null): array
{
    try {
        $sql = 'SELECT * FROM activity_log WHERE 1=1';
        $params = [];
        if ($adminId !== null) {
            $sql .= ' AND admin_id = ?';
            $params[] = $adminId;
        }
        if ($action !== null && $action !== '') {
            $sql .= ' AND action = ?';
            $params[] = $action;
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . max(1, min(500, $limit));
        $stmt = ab_db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}
