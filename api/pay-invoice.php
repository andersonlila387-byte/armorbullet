<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/payments.php';

ab_session_start();
if (!ab_customer_logged_in() || !($customer = ab_customer())) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sign in required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($raw)) {
    $raw = $_POST;
}

$invoiceId = (int) ($raw['invoice_id'] ?? 0);
$gateway = (string) ($raw['gateway'] ?? 'manual');
if ($invoiceId < 1) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Missing invoice']);
    exit;
}

$result = ab_pay_start($invoiceId, (int) $customer['id'], $gateway, $customer);
echo json_encode($result);
