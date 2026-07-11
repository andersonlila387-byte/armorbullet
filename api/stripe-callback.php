<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/payments.php';

$sessionId = (string) ($_GET['session_id'] ?? '');
$base = ab_pay_app_base();
if ($sessionId === '') {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

$gw = ab_pay_gateway('stripe');
$secret = (string) (($gw['config']['secret_key'] ?? '') ?: '');
if ($secret === '') {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sessionId));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD => $secret . ':',
    CURLOPT_TIMEOUT => 30,
]);
$raw = curl_exec($ch);
curl_close($ch);
$data = json_decode((string) $raw, true);

if (($data['payment_status'] ?? '') !== 'paid' && ($data['status'] ?? '') !== 'complete') {
    header('Location: ' . $base . '/account/billing-invoices?pay=failed');
    exit;
}

$invoiceId = (int) ($data['metadata']['invoice_id'] ?? $data['client_reference_id'] ?? 0);
$customerId = (int) ($data['metadata']['customer_id'] ?? 0);
if ($customerId < 1 && $invoiceId > 0) {
    $inv = ab_invoice_get($invoiceId, null);
    $customerId = (int) ($inv['customer_id'] ?? 0);
}
if ($invoiceId < 1 || $customerId < 1) {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

ab_pay_complete_success($invoiceId, $customerId, 'stripe', $sessionId);
header('Location: ' . $base . '/account/invoice?id=' . $invoiceId . '&pay=success');
exit;
