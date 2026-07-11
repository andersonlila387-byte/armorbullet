<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/payments.php';

$status = (string) ($_GET['status'] ?? '');
$txRef = (string) ($_GET['tx_ref'] ?? '');
$transactionId = (string) ($_GET['transaction_id'] ?? '');
$base = ab_pay_app_base();

if ($status !== 'successful' && $status !== 'completed') {
    header('Location: ' . $base . '/account/billing-invoices?pay=failed');
    exit;
}

$gw = ab_pay_gateway('flutterwave');
$secret = (string) (($gw['config']['secret_key'] ?? '') ?: '');
if ($secret === '' || $transactionId === '') {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

$ch = curl_init('https://api.flutterwave.com/v3/transactions/' . rawurlencode($transactionId) . '/verify');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret],
    CURLOPT_TIMEOUT => 30,
]);
$raw = curl_exec($ch);
curl_close($ch);
$data = json_decode((string) $raw, true);

if (($data['status'] ?? '') !== 'success' || ($data['data']['status'] ?? '') !== 'successful') {
    header('Location: ' . $base . '/account/billing-invoices?pay=failed');
    exit;
}

$meta = $data['data']['meta'] ?? [];
// Flutterwave may return meta as object or nested
$invoiceId = (int) ($meta['invoice_id'] ?? 0);
$customerId = (int) ($meta['customer_id'] ?? 0);

if ($invoiceId < 1) {
    // Fallback: parse tx_ref AB-FW-{invoice}-{attempt}-...
    if (preg_match('/^AB-FW-(\d+)-(\d+)-/', $txRef, $m)) {
        $invoiceId = (int) $m[1];
    }
}
if ($customerId < 1 && $invoiceId > 0) {
    $inv = ab_invoice_get($invoiceId, null);
    $customerId = (int) ($inv['customer_id'] ?? 0);
}

if ($invoiceId < 1 || $customerId < 1) {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

ab_pay_complete_success($invoiceId, $customerId, 'flutterwave', $txRef !== '' ? $txRef : $transactionId);
header('Location: ' . $base . '/account/invoice?id=' . $invoiceId . '&pay=success');
exit;
