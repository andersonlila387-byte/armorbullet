<?php
/**
 * FlowWithLit webhook — verify signature with server-side webhook_secret only.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/payments.php';
require_once dirname(__DIR__) . '/includes/invoices.php';

$raw = (string) file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = array_merge($_GET, $_POST);
}

$gw = ab_pay_gateway('flowwithlit');
$config = is_array($gw['config'] ?? null) ? $gw['config'] : [];
$secret = (string) ($config['webhook_secret'] ?? '');

$sig = (string) (
    $_SERVER['HTTP_X_FLOWWITHLIT_SIGNATURE']
    ?? $_SERVER['HTTP_X_WEBHOOK_SIGNATURE']
    ?? $_SERVER['HTTP_X_SIGNATURE']
    ?? ''
);

if ($secret !== '' && $sig !== '' && $raw !== '') {
    $calc = hash_hmac('sha256', $raw, $secret);
    $calcHex = $calc;
    $calcB64 = base64_encode(hash_hmac('sha256', $raw, $secret, true));
    if (
        !hash_equals($calcHex, $sig)
        && !hash_equals('sha256=' . $calcHex, $sig)
        && !hash_equals($calcB64, $sig)
    ) {
        http_response_code(401);
        echo 'invalid signature';
        exit;
    }
}

$status = strtolower((string) ($data['status'] ?? $data['payment_status'] ?? $data['event'] ?? ''));
$paid = in_array($status, ['paid', 'success', 'successful', 'completed', 'complete', 'payment.succeeded'], true)
    || (!empty($data['paid']) && $data['paid'] === true);

$orderId = (string) (
    $data['order_id']
    ?? $data['orderId']
    ?? $data['reference']
    ?? ($data['metadata']['order_id'] ?? '')
    ?? ($data['data']['order_id'] ?? '')
    ?? ''
);
$paymentId = (string) ($data['id'] ?? $data['payment_id'] ?? $orderId);

$meta = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
$invoiceId = (int) ($meta['invoice_id'] ?? $data['invoice_id'] ?? 0);
$customerId = (int) ($meta['customer_id'] ?? $data['customer_id'] ?? 0);

if (($invoiceId < 1 || $customerId < 1) && $orderId !== '') {
    $attempt = ab_pay_attempt_by_ref($orderId);
    if ($attempt) {
        $invoiceId = (int) $attempt['invoice_id'];
        $customerId = (int) $attempt['customer_id'];
        $am = json_decode((string) ($attempt['meta_json'] ?? '{}'), true);
        if (is_array($am)) {
            $invoiceId = (int) ($am['invoice_id'] ?? $invoiceId);
            $customerId = (int) ($am['customer_id'] ?? $customerId);
        }
    }
}

if ($invoiceId < 1 && preg_match('/AB-FWL-(\d+)-(\d+)/', $orderId, $m)) {
    $invoiceId = (int) $m[1];
    try {
        $st = ab_db()->prepare('SELECT customer_id FROM invoices WHERE id = ? LIMIT 1');
        $st->execute([$invoiceId]);
        $customerId = (int) $st->fetchColumn();
    } catch (Throwable $e) {
    }
}

if ($paid && $invoiceId > 0 && $customerId > 0) {
    ab_pay_complete_success($invoiceId, $customerId, 'flowwithlit', $paymentId);
}

http_response_code(200);
echo 'OK';
exit;
