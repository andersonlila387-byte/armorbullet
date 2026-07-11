<?php
/**
 * Paymento IPN + return redirect.
 * Secrets (api_key, secret_key) stay server-side only.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/payments.php';
require_once dirname(__DIR__) . '/includes/invoices.php';

$isReturn = isset($_GET['return']) || isset($_GET['Token']) || isset($_POST['Token']);
$raw = (string) file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    $payload = array_merge($_GET, $_POST);
}

$gw = ab_pay_gateway('paymento');
$config = is_array($gw['config'] ?? null) ? $gw['config'] : [];
$apiKey = (string) ($config['api_key'] ?? '');
$secret = (string) ($config['secret_key'] ?? $config['ipn_secret'] ?? '');

$token = (string) ($payload['Token'] ?? $payload['token'] ?? '');
$orderId = (string) ($payload['OrderId'] ?? $payload['orderId'] ?? $payload['order_id'] ?? '');
$orderStatus = (int) ($payload['OrderStatus'] ?? $payload['orderStatus'] ?? -1);

// HMAC on IPN (not always present on browser return)
if (!$isReturn && $secret !== '' && $raw !== '') {
    $sig = (string) ($_SERVER['HTTP_X_HMAC_SHA256_SIGNATURE'] ?? '');
    if ($sig !== '') {
        $calc = strtoupper(hash_hmac('sha256', $raw, $secret));
        if (!hash_equals($calc, strtoupper($sig))) {
            http_response_code(401);
            echo 'invalid signature';
            exit;
        }
    }
}

$invoiceId = 0;
$customerId = 0;
$attempt = $orderId !== '' ? ab_pay_attempt_by_ref($orderId) : null;
if ($attempt) {
    $invoiceId = (int) $attempt['invoice_id'];
    $customerId = (int) $attempt['customer_id'];
    $meta = json_decode((string) ($attempt['meta_json'] ?? '{}'), true);
    if (is_array($meta)) {
        if ($token === '' && !empty($meta['token'])) {
            $token = (string) $meta['token'];
        }
        $invoiceId = (int) ($meta['invoice_id'] ?? $invoiceId);
        $customerId = (int) ($meta['customer_id'] ?? $customerId);
    }
}
if ($invoiceId < 1 && preg_match('/^AB-(\d+)-(\d+)/', $orderId, $m)) {
    $invoiceId = (int) $m[1];
    try {
        $st = ab_db()->prepare('SELECT customer_id FROM invoices WHERE id = ? LIMIT 1');
        $st->execute([$invoiceId]);
        $customerId = (int) $st->fetchColumn();
    } catch (Throwable $e) {
    }
}

// Status 7 = Paid — verify with API then complete
$paid = ($orderStatus === 7);
if ($paid && $token !== '' && $apiKey !== '') {
    $ch = curl_init('https://api.paymento.io/v1/payment/verify');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Api-key: ' . $apiKey,
            'Content-Type: application/json',
            'Accept: text/plain',
        ],
        CURLOPT_POSTFIELDS => json_encode(['token' => $token]),
        CURLOPT_TIMEOUT => 30,
    ]);
    $vraw = curl_exec($ch);
    curl_close($ch);
    $vdata = json_decode((string) $vraw, true);
    if (empty($vdata['success'])) {
        $paid = false;
    }
}

if ($paid && $invoiceId > 0 && $customerId > 0) {
    ab_pay_complete_success($invoiceId, $customerId, 'paymento', $token !== '' ? $token : $orderId);
}

if ($isReturn) {
    $base = ab_pay_app_base();
    if ($invoiceId > 0) {
        $flag = $paid ? 'success' : 'failed';
        header('Location: ' . $base . '/account/invoice?id=' . $invoiceId . '&pay=' . $flag);
    } else {
        header('Location: ' . $base . '/account/billing-invoices?pay=' . ($paid ? 'success' : 'failed'));
    }
    exit;
}

http_response_code(200);
echo 'OK';
exit;
