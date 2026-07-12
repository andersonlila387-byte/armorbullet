<?php
/**
 * Reconciliation — finds payment_attempts stuck in pending/processing (the
 * webhook/redirect callback never arrived) past a given age, re-verifies each
 * directly with its gateway (ab_pay_verify(), includes/payments.php), and
 * completes it (mark paid + provision + email) if the gateway confirms paid.
 * This is what closes the "customer paid but connection dropped" gap
 * automatically, without an admin needing to click anything.
 *
 * Usage:
 *   php tools/reconcile_payments.php [minutes=10]
 *
 * Schedule this on a recurring basis in production — e.g. cron, every 10
 * minutes: run "crontab -e" and add a line calling
 * /usr/bin/php /path/to/hosting/tools/reconcile_payments.php 10, redirected
 * to a log file. On Windows, register the equivalent in Task Scheduler
 * pointing at C:\xampp\php\php.exe with this script as the argument.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/payments.php';
require_once dirname(__DIR__) . '/includes/invoices.php';

$minutes = max(0, (int) ($argv[1] ?? 10));

echo "=== Armorbullet payment reconciliation ===\n";
echo "Checking attempts older than {$minutes} minute(s)...\n\n";

try {
    $stmt = ab_db()->prepare(
        "SELECT * FROM payment_attempts
         WHERE status IN ('pending','processing')
           AND gateway_code NOT IN ('manual','wallet')
           AND gateway_ref IS NOT NULL AND gateway_ref <> ''
           AND created_at < (NOW() - INTERVAL ? MINUTE)
         ORDER BY id ASC"
    );
    $stmt->execute([$minutes]);
    $attempts = $stmt->fetchAll();
} catch (Throwable $e) {
    fwrite(STDERR, 'Could not query payment_attempts: ' . $e->getMessage() . "\n");
    exit(1);
}

if ($attempts === []) {
    echo "Nothing to reconcile.\n";
    exit(0);
}

$completed = 0;
$failed = 0;
$inconclusive = 0;

foreach ($attempts as $attempt) {
    $id = (int) $attempt['id'];
    $invoiceId = (int) $attempt['invoice_id'];
    $customerId = (int) $attempt['customer_id'];
    $gateway = (string) $attempt['gateway_code'];
    $ref = (string) $attempt['gateway_ref'];

    echo "Attempt #{$id} (invoice #{$invoiceId}, {$gateway}, ref={$ref})... ";

    $verify = ab_pay_verify($attempt);
    if (!$verify['ok']) {
        echo "SKIP — could not reach gateway: " . ($verify['error'] ?? 'unknown') . "\n";
        $inconclusive++;
        continue;
    }
    if (!$verify['paid']) {
        echo "NOT PAID — marking attempt failed.\n";
        try {
            ab_db()->prepare("UPDATE payment_attempts SET status = 'failed' WHERE id = ?")->execute([$id]);
        } catch (Throwable $e) {
        }
        $failed++;
        continue;
    }

    $ok = ab_pay_complete_success($invoiceId, $customerId, $gateway, $ref);
    if ($ok) {
        echo "PAID — invoice completed (marked paid, provisioned, emailed).\n";
        $completed++;
    } else {
        echo "PAID at gateway but ab_pay_complete_success() returned false — check invoice #{$invoiceId} manually.\n";
        $inconclusive++;
    }
}

echo "\nDone. Completed: {$completed}, marked failed: {$failed}, inconclusive: {$inconclusive}.\n";
exit(0);
