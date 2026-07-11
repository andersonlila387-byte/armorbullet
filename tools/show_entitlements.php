<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/plan_entitlements.php';
foreach (['starter', 'business', 'pro', ''] as $s) {
    $e = ab_plan_entitlements($s);
    echo ($s !== '' ? $s : 'default') . ': '
        . 'ftp=' . (int) $e['create_ftp']
        . ' db=' . (int) $e['create_db']
        . ' ssl=' . (int) $e['auto_ssl']
        . ' php=' . $e['php_version']
        . ' disk=' . $e['disk_gb']
        . ' sites=' . $e['websites']
        . ' dbs=' . $e['db_slots']
        . ' ssh=' . (int) $e['ssh']
        . PHP_EOL;
}
