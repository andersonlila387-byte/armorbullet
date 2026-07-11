<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/payments.php';

$ref = (string) ($_GET['reference'] ?? $_GET['trxref'] ?? '');
$base = ab_pay_app_base();

if ($ref === '') {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

$gw = ab_pay_gateway('paystack');
$secret = (string) (($gw['config']['secret_key'] ?? '') ?: '');
if ($secret === '') {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

$ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($ref));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret],
    CURLOPT_TIMEOUT => 30,
]);
$raw = curl_exec($ch);
curl_close($ch);
$data = json_decode((string) $raw, true);

if (($data['data']['status'] ?? '') !== 'success') {
    header('Location: ' . $base . '/account/billing-invoices?pay=failed');
    exit;
}

$meta = $data['data']['metadata'] ?? [];
$invoiceId = (int) ($meta['invoice_id'] ?? 0);
$customerId = (int) ($meta['customer_id'] ?? 0);
if ($invoiceId < 1 || $customerId < 1) {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

ab_pay_complete_success($invoiceId, $customerId, 'paystack', $ref);
header('Location: ' . $base . '/account/invoice?id=' . $invoiceId . '&pay=success');
exit;
