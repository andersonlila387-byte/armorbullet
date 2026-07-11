<?php
/**
 * NOWPayments IPN — server-side only (never expose api_key / ipn_secret).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/payments.php';
require_once dirname(__DIR__) . '/includes/invoices.php';

$raw = (string) file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo 'bad json';
    exit;
}

$gw = ab_pay_gateway('nowpayments');
$ipnSecret = (string) (($gw['config']['ipn_secret'] ?? '') ?: '');
$sig = (string) ($_SERVER['HTTP_X_NOWPAYMENTS_SIG'] ?? '');

// Verify HMAC if secret configured
if ($ipnSecret !== '' && $sig !== '') {
    $sorted = $data;
    ksort($sorted);
    $expect = hash_hmac('sha512', json_encode($sorted) ?: $raw, $ipnSecret);
    // NOWPayments also accepts hmac of raw body variants
    $expect2 = hash_hmac('sha512', $raw, $ipnSecret);
    if (!hash_equals($expect, $sig) && !hash_equals($expect2, $sig)) {
        http_response_code(401);
        echo 'invalid sig';
        exit;
    }
}

$status = strtolower((string) ($data['payment_status'] ?? $data['status'] ?? ''));
$paid = in_array($status, ['finished', 'confirmed', 'sending', 'partially_paid'], true)
    || $status === 'finished';

// Only fully finished counts as paid for fulfillment
$fullyPaid = in_array($status, ['finished', 'confirmed'], true);

$orderId = (string) ($data['order_id'] ?? '');
$paymentId = (string) ($data['payment_id'] ?? $data['id'] ?? $orderId);

$attempt = ab_pay_attempt_by_ref($orderId);
$invoiceId = 0;
$customerId = 0;
if ($attempt) {
    $invoiceId = (int) $attempt['invoice_id'];
    $customerId = (int) $attempt['customer_id'];
    $meta = json_decode((string) ($attempt['meta_json'] ?? '{}'), true);
    if (is_array($meta)) {
        $invoiceId = (int) ($meta['invoice_id'] ?? $invoiceId);
        $customerId = (int) ($meta['customer_id'] ?? $customerId);
    }
}

// Fallback parse AB-{invoice}-{attempt}
if ($invoiceId < 1 && preg_match('/^AB-(\d+)-(\d+)/', $orderId, $m)) {
    $invoiceId = (int) $m[1];
    try {
        $st = ab_db()->prepare('SELECT customer_id FROM invoices WHERE id = ? LIMIT 1');
        $st->execute([$invoiceId]);
        $customerId = (int) $st->fetchColumn();
    } catch (Throwable $e) {
    }
}

if ($fullyPaid && $invoiceId > 0 && $customerId > 0) {
    ab_pay_complete_success($invoiceId, $customerId, 'nowpayments', $paymentId);
}

http_response_code(200);
echo 'OK';
exit;
