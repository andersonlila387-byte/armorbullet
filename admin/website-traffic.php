<?php
/**
 * Fragment endpoint — recent access-log tail + a simple hit count for the
 * "Traffic" drawer on admin/websites.php. This reads the real web server
 * access log via aaPanel (includes/logs.php); it is not a dedicated visitor
 * analytics service — no geo/referrer/device breakdown, just raw hits.
 */
declare(strict_types=1);
$ab_admin_page = 'website-traffic';
require __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__) . '/includes/logs.php';
ab_require_admin();
ab_require_permission('services.view');

header('Content-Type: text/plain; charset=UTF-8');

$serviceId = (int) ($_GET['service_id'] ?? 0);
$customerId = (int) ($_GET['customer_id'] ?? 0);

$result = ab_logs_fetch($serviceId, $customerId, 'access', 200);
if (empty($result['ok'])) {
    echo 'Could not load access log: ' . ($result['error'] ?? 'unknown error');
    exit;
}

$log = (string) ($result['log'] ?? '');
$lines = $log !== '' ? array_filter(explode("\n", trim($log))) : [];
$hitCount = count($lines);

echo "{$hitCount} request" . ($hitCount === 1 ? '' : 's') . " in the tail of the access log\n";
echo str_repeat('-', 40) . "\n\n";
echo $log !== '' ? $log : '(access log is empty)';
