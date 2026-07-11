<?php
/**
 * Key/value settings table (general, company info, branding — non-secret only).
 * Payment/SMTP secrets stay in config/config.php; see includes/config_writer.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_settings_ensure_table(): void
{
    try {
        ab_db()->exec(
            "CREATE TABLE IF NOT EXISTS settings (
                `key` VARCHAR(100) NOT NULL PRIMARY KEY,
                `value` TEXT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
    }
}

function ab_get_setting(string $key, string $default = ''): string
{
    try {
        $stmt = ab_db()->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false && $val !== null ? (string) $val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

/** @return array<string,string> */
function ab_get_settings(array $keys): array
{
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = ab_get_setting($k);
    }
    return $out;
}

function ab_set_setting(string $key, string $value): bool
{
    ab_settings_ensure_table();
    try {
        ab_db()->prepare(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
        )->execute([$key, $value]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** @param array<string,string> $pairs */
function ab_set_settings(array $pairs): bool
{
    $ok = true;
    foreach ($pairs as $k => $v) {
        $ok = ab_set_setting($k, $v) && $ok;
    }
    return $ok;
}
