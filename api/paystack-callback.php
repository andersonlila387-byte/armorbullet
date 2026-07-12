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

$verify = ab_pay_verify_paystack($ref);
if (!$verify['paid']) {
    header('Location: ' . $base . '/account/billing-invoices?pay=' . ($verify['ok'] ? 'failed' : 'error'));
    exit;
}

$attempt = ab_pay_attempt_by_ref($ref);
$invoiceId = (int) ($attempt['invoice_id'] ?? 0);
$customerId = (int) ($attempt['customer_id'] ?? 0);
if ($invoiceId < 1 || $customerId < 1) {
    header('Location: ' . $base . '/account/billing-invoices?pay=error');
    exit;
}

ab_pay_complete_success($invoiceId, $customerId, 'paystack', $ref);
header('Location: ' . $base . '/account/invoice?id=' . $invoiceId . '&pay=success');
exit;
