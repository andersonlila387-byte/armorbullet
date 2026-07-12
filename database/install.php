<?php
/**
 * One-time database installer — creates the database (if it doesn't already
 * exist) and runs schema.sql + every migrate_*.sql file, in dependency order,
 * against whatever database config/config.php actually points at.
 *
 * Important: every .sql file in this folder hardcodes `USE \`armorbullet_host\`;`
 * (and schema.sql also has `CREATE DATABASE armorbullet_host`) — those lines
 * are stripped out here and replaced with the real configured database name,
 * so this works correctly even when your database is named something else
 * (e.g. an aaPanel-provisioned name like sql_armorbullet_host).
 *
 * Safe to re-run: every statement in these files is idempotent
 * (CREATE TABLE IF NOT EXISTS, ADD COLUMN IF NOT EXISTS, ON DUPLICATE KEY
 * UPDATE), so running this more than once won't duplicate or damage data.
 *
 * Usage:
 *   CLI:     php database/install.php
 *   Browser: https://yourdomain/database/install.php?confirm=1
 *
 * Delete this file (or otherwise block it) once your database is set up —
 * a DB-creating script should not stay reachable on a live production site.
 */
declare(strict_types=1);

if (!function_exists('mb_substr')) {
    echo "FATAL ERROR: The 'mbstring' PHP extension is not enabled, but it is required.\n";
    echo "Please enable it in your php.ini file (e.g., remove the semicolon from ';extension=mbstring') and restart your web server.\n";
    exit(1);
}
require_once __DIR__ . '/../includes/db.php'; // for ab_config() only

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
    if (!isset($_GET['confirm'])) {
        echo "This will create/update your database from config/config.php.\n";
        echo "Add ?confirm=1 to the URL to actually run it.\n";
        exit;
    }
}

function ab_install_out(string $s): void
{
    echo $s;
}

$dbCfg = ab_config()['db'] ?? [];
$host = (string) ($dbCfg['host'] ?? '127.0.0.1');
$port = (int) ($dbCfg['port'] ?? 3306);
$name = (string) ($dbCfg['name'] ?? '');
$user = (string) ($dbCfg['user'] ?? '');
$pass = (string) ($dbCfg['pass'] ?? '');
$charset = (string) ($dbCfg['charset'] ?? 'utf8mb4');

if ($name === '' || $user === '') {
    ab_install_out("No database name/user configured in config/config.php — fill in the 'db' section first.\n");
    exit(1);
}

ab_install_out("=== Armorbullet database installer ===\n");
ab_install_out("Target: {$host}:{$port} / database `{$name}` as `{$user}`\n\n");

try {
    // Connect to the server first (no specific DB) so we can create it if needed.
    $pdo = new PDO("mysql:host={$host};port={$port};charset={$charset}", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$name}`");
    ab_install_out("Connected, database `{$name}` ready.\n\n");
} catch (Throwable $e) {
    ab_install_out("FAILED to connect/create database: " . $e->getMessage() . "\n");
    exit(1);
}

// Dependency-safe order — later files ALTER tables that earlier files CREATE.
$files = [
    'schema.sql',
    'migrate_admin_system.sql',       // creates chat_threads/chat_messages/announcements, needed below
    'migrate_customers.sql',
    'migrate_services_payments.sql',  // creates customer_services, needed by migrate_cycle_months.sql
    'migrate_invoices_notifications.sql',
    'migrate_cycle_months.sql',
    'migrate_wallet.sql',
    'migrate_promo_codes.sql',        // ALTERs announcements, needs migrate_admin_system.sql
    'migrate_refunds.sql',
    'migrate_chat_ai.sql',            // ALTERs chat_threads/chat_messages
    'migrate_chat_notify.sql',
    'migrate_chat_attachments.sql',
];

$totalOk = 0;
$totalFail = 0;

foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    if (!is_file($path)) {
        ab_install_out("SKIP {$file} (not found)\n");
        continue;
    }
    ab_install_out("--- {$file} ---\n");
    $sql = file_get_contents($path);

    // Strip full-line `--` comments FIRST (some contain a literal ';' inside
    // parenthetical asides, which would otherwise break the semicolon split
    // below into a bogus non-comment fragment) and CREATE DATABASE / USE
    // statements baked into the files — we already selected the real
    // configured database above.
    $sql = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*CREATE DATABASE.+?;\s*$/mis', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*USE\s+`?\w+`?\s*;\s*$/mi', '', $sql) ?? $sql;

    $statements = array_filter(array_map('trim', explode(';', $sql)), static fn ($s) => $s !== '');

    $fileOk = 0;
    $fileFail = 0;
    foreach ($statements as $stmt) {
        try {
            $pdo->exec($stmt);
            $fileOk++;
        } catch (Throwable $e) {
            $fileFail++;
            ab_install_out("  ERROR: " . $e->getMessage() . "\n");
            ab_install_out("  (statement: " . mb_substr(preg_replace('/\s+/', ' ', $stmt), 0, 120) . "...)\n");
        }
    }
    ab_install_out("  {$fileOk} statement(s) ok, {$fileFail} failed.\n\n");
    $totalOk += $fileOk;
    $totalFail += $fileFail;
}

ab_install_out("=== Done. {$totalOk} statements succeeded, {$totalFail} failed. ===\n");
if ($totalFail === 0) {
    ab_install_out("Database is ready. Delete database/install.php now — it shouldn't stay reachable in production.\n");
} else {
    ab_install_out("Some statements failed — review the errors above. Re-running is safe once you've fixed the cause.\n");
}
