<?php
/**
 * Safe rewrite of config/config.php for admin-editable secrets (SMTP, payment
 * gateway keys) that intentionally do NOT live in the `settings` DB table.
 * Keeps a one-generation .bak, merges rather than replaces, and writes atomically.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ab_config_path(): string
{
    return dirname(__DIR__) . '/config/config.php';
}

function ab_config_is_writable(): bool
{
    $path = ab_config_path();
    return is_file($path) && is_writable($path);
}

/**
 * Deep-merge $patch into the live config array and write it back.
 * Blank string values in $patch are dropped before merging so an empty
 * "leave unchanged" field never overwrites an existing secret.
 */
function ab_config_update(array $patch): bool
{
    $path = ab_config_path();
    if (!is_file($path) || !is_writable($path)) {
        return false;
    }
    $current = require $path;
    if (!is_array($current)) {
        return false;
    }
    $patch = ab_config_strip_blanks($patch);
    $merged = array_replace_recursive($current, $patch);

    $export = var_export($merged, true);
    $php = "<?php\n/**\n * Written by admin system settings on " . date('c') . ".\n */\nreturn " . $export . ";\n";

    try {
        @copy($path, $path . '.bak');
    } catch (Throwable $e) {
    }

    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $php, LOCK_EX) === false) {
        return false;
    }
    return @rename($tmp, $path);
}

function ab_config_strip_blanks(array $arr): array
{
    $out = [];
    foreach ($arr as $k => $v) {
        if (is_array($v)) {
            $stripped = ab_config_strip_blanks($v);
            if ($stripped !== []) {
                $out[$k] = $stripped;
            }
            continue;
        }
        if ($v === '' || $v === null) {
            continue;
        }
        $out[$k] = $v;
    }
    return $out;
}

/** Mask a secret for display: keep first/last 2 chars, blank shows as empty (never echoes real value into HTML). */
function ab_config_masked(string $value): string
{
    if ($value === '') {
        return '';
    }
    $len = strlen($value);
    if ($len <= 6) {
        return str_repeat('•', $len);
    }
    return substr($value, 0, 3) . str_repeat('•', max(3, $len - 6)) . substr($value, -3);
}
