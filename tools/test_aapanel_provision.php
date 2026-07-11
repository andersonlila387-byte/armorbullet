<?php
/**
 * Dry-run / live test: create a throwaway site on aaPanel.
 * Usage: php tools/test_aapanel_provision.php
 *        php tools/test_aapanel_provision.php --live
 *
 * Without --live only tests API auth. With --live creates then you should delete the test site in panel.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/aapanel.php';

$live = in_array('--live', $argv ?? [], true);

echo "=== aaPanel provision test ===\n";
$probe = ab_aapanel_probe_network();
foreach ($probe['steps'] as $s) {
    echo (!empty($s['ok']) ? '[OK]  ' : '[FAIL]') . $s['name'] . ' — ' . $s['detail'] . "\n";
}
echo $probe['summary'] . "\n\n";

if (empty($probe['ok']) || !ab_aapanel_configured()) {
    echo "Cannot continue — fix connection first.\n";
    exit(1);
}

if (!$live) {
    echo "Auth looks OK. Re-run with --live to create a test site:\n";
    echo "  php tools/test_aapanel_provision.php --live\n";
    exit(0);
}

$domain = 'ab-test-' . date('ymdHis') . '.' . (ab_aapanel_config()['default_domain_suffix'] ?: 'test.local');
echo "Creating test site: {$domain}\n";

$res = ab_aapanel_add_site([
    'domain' => $domain,
    'php' => ab_aapanel_config()['php_version'],
    'ps' => 'Armorbullet API test — safe to delete',
    'ftp' => false,
    'sql' => true,
    'db_user' => 'abtest' . random_int(100, 999),
    'db_pass' => ab_aapanel_random_password(12),
    'db_name' => 'abtest' . random_int(100, 999),
]);

if (!empty($res['ok'])) {
    echo "[OK] Site created\n";
    echo '  path: ' . ($res['path'] ?? '') . "\n";
    if (!empty($res['database'])) {
        echo '  db: ' . json_encode($res['database']) . "\n";
    }
    echo "Delete this test site in aaPanel when done.\n";
    exit(0);
}

echo '[FAIL] ' . ($res['error'] ?? 'unknown') . "\n";
if (!empty($res['data'])) {
    echo json_encode($res['data'], JSON_PRETTY_PRINT) . "\n";
}
exit(1);
